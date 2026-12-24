<?php

namespace App\Controllers;

use App\Models\GajiKaryawan as GajiKaryawanModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Penggajian extends BaseController
{
    private GajiKaryawanModel $gaji;

    public function __construct()
    {
        $this->gaji = new GajiKaryawanModel();
    }

    public function index()
    {
        return view('finance/gaji', [
            'tittle' => 'Data Gaji Karyawan - VSKomputer',
            'bulan' => (int) date('n'),
            'tahun' => (int) date('Y'),
        ]);
    }

    public function data()
    {
        [$bulan, $tahun] = $this->periodParameters();
        if ($bulan === null) {
            return $this->jsonError('Bulan atau tahun tidak valid.', 422);
        }

        $period = sprintf('%04d-%02d-01', $tahun, $bulan);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Data gaji berhasil dimuat.',
            'data' => [
                'rows' => $this->gaji->getPeriodRows($period),
                'summary' => $this->gaji->getPeriodSummary($period),
            ],
        ]);
    }

    public function generate()
    {
        [$bulan, $tahun] = $this->periodParameters();
        if ($bulan === null) {
            return $this->jsonError('Bulan atau tahun tidak valid.', 422);
        }

        $period = sprintf('%04d-%02d-01', $tahun, $bulan);
        if (is_periode_locked($period)) {
            return $this->jsonError(get_lock_message($period), 409);
        }
        $generated = $this->gaji->generateForPeriod($period);
        if ($generated === false) {
            log_message('error', 'Gagal membuat data gaji untuk periode ' . $period);
            return $this->jsonError('Data gaji gagal dibuat. Silakan coba kembali.', 500);
        }

        if ($generated > 0) {
            log_aktivitas('gaji', 'CREATE', $period, 'Membuat data gaji periode ' . $period, null, ['jumlah' => $generated]);
        }
        return $this->response->setJSON([
            'status' => 'success',
            'message' => $generated . ' data gaji berhasil dibuat.',
            'data' => ['generated' => $generated, 'periode_gaji' => $period],
        ]);
    }

    public function detail(int $id)
    {
        $record = $this->gaji->select(
            'gaji_karyawan.*, karyawan.nama_karyawan, jabatan.nama_jabatan, jabatan.departement_jabatan'
        )
            ->join('karyawan', 'karyawan.id_karyawan = gaji_karyawan.id_karyawan')
            ->join('jabatan', 'jabatan.id_jabatan = karyawan.id_jabatan')
            ->find($id);

        if ($record === null) {
            return $this->jsonError('Data gaji tidak ditemukan.', 404);
        }
        if ($record['payment_gaji'] !== null) {
            return $this->jsonError('Gaji yang sudah lunas tidak dapat diedit.', 409);
        }

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Data gaji siap diedit.',
            'data' => $record,
        ]);
    }

    public function update(int $id)
    {
        $record = $this->gaji->find($id);
        if ($record === null) {
            return $this->jsonError('Data gaji tidak ditemukan.', 404);
        }
        if (is_periode_locked((string) ($record['periode_gaji'] ?? ''))) {
            return $this->jsonError(get_lock_message((string) $record['periode_gaji']), 409);
        }
        if ($record['payment_gaji'] !== null) {
            return $this->jsonError('Gaji yang sudah lunas tidak dapat diedit.', 409);
        }

        $tunjangan = $this->request->getPost('tunjangan_gaji');
        $insentif = $this->request->getPost('insentif_gaji');
        $lembur = $this->request->getPost('lembur_gaji');
        $potongan = $this->request->getPost('potongan_gaji');
        $pph = $this->request->getPost('pph_gaji');
        $keterangan = trim((string) $this->request->getPost('keterangan_gaji'));
        if (
            !$this->isValidAmount($tunjangan)
            || !$this->isValidAmount($insentif)
            || !$this->isValidAmount($lembur)
            || !$this->isValidAmount($potongan)
            || !$this->isValidAmount($pph)
        ) {
            return $this->jsonError('Tunjangan, insentif, lembur, potongan, dan PPH harus berupa angka nol atau lebih.', 422);
        }
        if (mb_strlen($keterangan) > 255) {
            return $this->jsonError('Keterangan maksimal 255 karakter.', 422);
        }

        $data = [
            'tunjangan_gaji' => (float) $tunjangan,
            'insentif_gaji' => (float) $insentif,
            'lembur_gaji' => (float) $lembur,
            'potongan_gaji' => (float) $potongan,
            'pph_gaji' => (float) $pph,
            'total_gaji' => round((float) $record['gaji_pokok'] + (float) $tunjangan + (float) $insentif + (float) $lembur - (float) $potongan - (float) $pph, 2),
            'keterangan_gaji' => $keterangan === '' ? null : $keterangan,
        ];

        if (!$this->gaji->update($id, $data)) {
            return $this->jsonError('Perubahan gaji gagal disimpan.', 500);
        }

        log_aktivitas('gaji', 'UPDATE', (string) $id, 'Mengubah data gaji', $record, array_merge($record, $data));
        return $this->jsonSuccess('Perubahan gaji berhasil disimpan.', ['total_gaji' => $data['total_gaji']]);
    }

    public function pay(int $id)
    {
        $paymentDate = (string) $this->request->getPost('payment_gaji');
        if (!$this->isValidDate($paymentDate)) {
            return $this->jsonError('Tanggal pembayaran tidak valid.', 422);
        }
        if (is_periode_locked($paymentDate)) {
            return $this->jsonError(get_lock_message($paymentDate), 409);
        }

        $db = \Config\Database::connect();
        if (!$db->transBegin()) {
            return $this->jsonError('Transaksi pembayaran tidak dapat dimulai.', 500);
        }

        $record = $db->query(
            'SELECT * FROM gaji_karyawan WHERE id_gaji = ? FOR UPDATE',
            [$id]
        )->getRowArray();
        if ($record === null) {
            $db->transRollback();
            return $this->jsonError('Data gaji tidak ditemukan.', 404);
        }
        if (is_periode_locked((string) ($record['periode_gaji'] ?? ''))) {
            $db->transRollback();
            return $this->jsonError(get_lock_message((string) $record['periode_gaji']), 409);
        }
        if ($record['payment_gaji'] !== null) {
            $db->transRollback();
            return $this->jsonError('Gaji ini sudah dibayar.', 409);
        }

        $nomorSurat = $record['nomor_surat'];
        if ($nomorSurat === null || $nomorSurat === '') {
            $sequence = $db->table('gaji_surat_nomor')
                ->where('id_gaji', $id)
                ->get()
                ->getRowArray();

            if ($sequence === null) {
                if (!$db->table('gaji_surat_nomor')->insert(['id_gaji' => $id])) {
                    $db->transRollback();
                    log_message('error', 'Gagal membuat nomor surat untuk data gaji ' . $id);
                    return $this->jsonError('Nomor surat gagal dibuat.', 500);
                }
                $nomorUrut = (int) $db->insertID();
            } else {
                $nomorUrut = (int) $sequence['nomor_urut'];
            }

            $nomorSurat = sprintf('%03d/%s', $nomorUrut, date('m.Y', strtotime($paymentDate)));
        }

        if (!$db->table('gaji_karyawan')->where('id_gaji', $id)->update([
            'payment_gaji' => $paymentDate,
            'nomor_surat' => $nomorSurat,
        ]) || $db->transStatus() === false) {
            $db->transRollback();
            log_message('error', 'Gagal menyimpan pembayaran gaji ' . $id);
            return $this->jsonError('Pembayaran gagal disimpan.', 500);
        }

        if (!$db->transCommit()) {
            log_message('error', 'Gagal mengonfirmasi pembayaran gaji ' . $id);
            return $this->jsonError('Pembayaran gagal disimpan.', 500);
        }

        log_aktivitas('gaji', 'UPDATE', (string) $id, 'Mencatat pembayaran gaji', $record, [
            'payment_gaji' => $paymentDate, 'nomor_surat' => $nomorSurat,
        ]);
        return $this->jsonSuccess('Pembayaran gaji berhasil dicatat.', [
            'payment_gaji' => $paymentDate,
            'nomor_surat' => $nomorSurat,
        ]);
    }

    public function cancelPayment(int $id)
    {
        $record = $this->gaji->find($id);
        if ($record === null) {
            return $this->jsonError('Data gaji tidak ditemukan.', 404);
        }
        if (is_periode_locked((string) ($record['periode_gaji'] ?? ''))) {
            return $this->jsonError(get_lock_message((string) $record['periode_gaji']), 409);
        }
        if ($record['payment_gaji'] === null) {
            return $this->jsonError('Gaji ini belum dibayar.', 409);
        }
        if (!$this->gaji->update($id, ['payment_gaji' => null])) {
            return $this->jsonError('Pembatalan pembayaran gagal.', 500);
        }

        log_aktivitas('gaji', 'VOID', (string) $id, 'Membatalkan pembayaran gaji', $record, array_merge($record, ['payment_gaji' => null]));
        return $this->jsonSuccess('Pembayaran gaji berhasil dibatalkan.');
    }

    public function delete(int $id)
    {
        $record = $this->gaji->find($id);
        if ($record === null) {
            return $this->jsonError('Data gaji tidak ditemukan.', 404);
        }
        if (is_periode_locked((string) ($record['periode_gaji'] ?? ''))) {
            return $this->jsonError(get_lock_message((string) $record['periode_gaji']), 409);
        }
        if ($record['payment_gaji'] !== null) {
            return $this->jsonError('Gaji yang sudah lunas tidak dapat dihapus.', 409);
        }
        if (!$this->gaji->delete($id)) {
            return $this->jsonError('Data gaji gagal dihapus.', 500);
        }

        log_aktivitas('gaji', 'DELETE', (string) $id, 'Menghapus data gaji', $record, null);
        return $this->jsonSuccess('Data gaji berhasil dihapus.');
    }

    public function slip(int $id)
    {
        $slip = $this->gaji->select(
            'gaji_karyawan.*, karyawan.nama_karyawan, karyawan.nik_karyawan, karyawan.email_karyawan, karyawan.hp_karyawan, karyawan.bank_rekening_karyawan, karyawan.nomor_rekening_karyawan, karyawan.nama_rekening_karyawan, jabatan.nama_jabatan, jabatan.departement_jabatan'
        )
            ->join('karyawan', 'karyawan.id_karyawan = gaji_karyawan.id_karyawan')
            ->join('jabatan', 'jabatan.id_jabatan = karyawan.id_jabatan')
            ->find($id);

        if ($slip === null || $slip['payment_gaji'] === null) {
            throw PageNotFoundException::forPageNotFound('Slip gaji tidak tersedia.');
        }

        return view('finance/print_slip_gaji', ['slip' => $slip]);
    }

    private function periodParameters(): array
    {
        $month = filter_var($this->request->getGet('bulan') ?? $this->request->getPost('bulan'), FILTER_VALIDATE_INT);
        $year = filter_var($this->request->getGet('tahun') ?? $this->request->getPost('tahun'), FILTER_VALIDATE_INT);

        if ($month === false || $year === false || $month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
            return [null, null];
        }

        return [$month, $year];
    }

    private function isValidAmount(mixed $value): bool
    {
        return $value !== null && $value !== '' && is_numeric($value)
            && is_finite((float) $value) && (float) $value >= 0;
    }

    private function isValidDate(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        [$year, $month, $day] = array_map('intval', explode('-', $date));

        return checkdate($month, $day, $year);
    }

    private function jsonSuccess(string $message, array $data = [])
    {
        return $this->response->setJSON([
            'status' => 'success',
            'message' => $message,
            'data' => $data,
        ]);
    }

    private function jsonError(string $message, int $statusCode)
    {
        return $this->response->setStatusCode($statusCode)->setJSON([
            'status' => 'error',
            'message' => $message,
            'data' => null,
        ]);
    }
}
