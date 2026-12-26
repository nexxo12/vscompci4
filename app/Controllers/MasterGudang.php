<?php

namespace App\Controllers;

use App\Models\GudangReturModel;
use Hermawan\DataTables\DataTable;

class MasterGudang extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $summary = [];

        $summary[1] = $db->table('stok_gudang sg')
            ->select('COUNT(CASE WHEN sg.STOK > 0 THEN 1 END) AS TOTAL_SKU', false)
            ->select('COALESCE(SUM(sg.STOK), 0) AS TOTAL_UNIT', false)
            ->select('COALESCE(SUM(sg.STOK * mb.HARGA_BELI_MASTER), 0) AS TOTAL_VALUASI', false)
            ->join('master_barang mb', 'mb.ID_BARANG = sg.ID_BARANG')
            ->where('sg.ID_GUDANG', 1)
            ->get()
            ->getRowArray();
        $summary[2] = (new GudangReturModel($db))->ringkasan();
        $summary[3] = $db->table('aset_inventaris ai')
            ->select('COUNT(DISTINCT ai.ID_BARANG) AS TOTAL_SKU', false)
            ->select('COALESCE(COUNT(CASE WHEN ai.STATUS_ASET="AKTIF" THEN 1 END),0) AS TOTAL_UNIT', false)
            ->select('COALESCE(SUM(CASE WHEN ai.STATUS_ASET="AKTIF" THEN ai.HARGA_PEROLEHAN ELSE 0 END),0) AS TOTAL_VALUASI', false)
            ->where('ai.ID_GUDANG', 3)
            ->get()
            ->getRowArray();
        $summary[3]['TOTAL_NILAI_BUKU'] = 0.0;
        $assetsForBook = $db->table('aset_inventaris')
            ->select('HARGA_PEROLEHAN,TGL_PEROLEHAN,MASA_MANFAAT_BULAN,NILAI_RESIDU')
            ->where('ID_GUDANG', 3)
            ->where('STATUS_ASET', 'AKTIF')
            ->get()
            ->getResultArray();
        $today = new \DateTimeImmutable(date('Y-m-d'));
        foreach ($assetsForBook as $asset) {
            $harga = (float) ($asset['HARGA_PEROLEHAN'] ?? 0);
            $residu = (float) ($asset['NILAI_RESIDU'] ?? 0);
            $masa = (int) ($asset['MASA_MANFAAT_BULAN'] ?? 0);
            if ($masa <= 0 || $harga <= $residu) {
                $summary[3]['TOTAL_NILAI_BUKU'] += $harga;
                continue;
            }
            $perolehan = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $asset['TGL_PEROLEHAN']);
            $bulan = $perolehan
                ? max(0, ((int) $today->format('Y') - (int) $perolehan->format('Y')) * 12 + ((int) $today->format('m') - (int) $perolehan->format('m')))
                : 0;
            $akumulasi = min((($harga - $residu) / (float) $masa) * (float) $bulan, $harga - $residu);
            $summary[3]['TOTAL_NILAI_BUKU'] += $harga - $akumulasi;
        }

        return view('/master/masterGudang', [
            'tittle' => 'Master Gudang - VSKomputer',
            'summary' => $summary,
            'warehouses' => $db->table('master_gudang')->where('STATUS_AKTIF', 1)->orderBy('ID_GUDANG')->get()->getResultArray(),
        ]);
    }

    public function stokData()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses AJAX diperlukan.']);
        }

        $db = \Config\Database::connect();
        $builder = $db->table('stok_gudang sg')
            ->select('sg.ID_BARANG, mb.NAMA_BARANG, k.KATEGORI, mg.NAMA_GUDANG, sg.STOK, mb.SATUAN, mb.HARGA_BELI_MASTER')
            ->join('master_barang mb', 'mb.ID_BARANG = sg.ID_BARANG')
            ->join('kategori k', 'k.ID_KATEGORI = mb.ID_KATEGORI', 'left')
            ->join('master_gudang mg', 'mg.ID_GUDANG = sg.ID_GUDANG')
            ->orderBy('mb.NAMA_BARANG', 'ASC');

        $warehouseId = $this->request->getPost('gudang');
        if (is_scalar($warehouseId) && in_array((string) $warehouseId, ['1', '2', '3'], true)) {
            $builder->where('sg.ID_GUDANG', (int) $warehouseId);
        }

        return DataTable::of($builder)
            ->add('HARGA_MODAL', static function ($row) {
                return (float) ($row->HARGA_BELI_MASTER ?? 0);
            })
            ->add('TOTAL_VALUASI', static function ($row) {
                return (float) ((int) $row->STOK * (float) ($row->HARGA_BELI_MASTER ?? 0));
            })
            ->toJson(true);
    }

    public function returData()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses AJAX diperlukan.']);
        }

        $builder = (new GudangReturModel())->stokRetur()
            ->select('sg.ID_BARANG, mb.NAMA_BARANG, k.KATEGORI, mb.SATUAN, sg.STOK')
            ->select("REGEXP_REPLACE(mb.NAMA_BARANG, '^[^[:alnum:]]+', '') AS NAMA_BARANG_URUT", false)
            ->select('COALESCE(mb.HARGA_BELI_MASTER, 0) AS HARGA_BELI_MASTER', false)
            ->select('sg.STOK * COALESCE(mb.HARGA_BELI_MASTER, 0) AS TOTAL_HARGA', false)
            ->join('kategori k', 'k.ID_KATEGORI = mb.ID_KATEGORI', 'left');

        return DataTable::of($builder)->addNumbering('nomor')->toJson(true);
    }

    public function mutasiData()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses AJAX diperlukan.']);
        }

        $builder = \Config\Database::connect()->table('mutasi_gudang mg')
            ->select(
                'mg.NO_MUTASI, mg.TANGGAL_MUTASI, mb.ID_BARANG, mb.NAMA_BARANG, mg.DARI_GUDANG, ' .
                'mg.KE_GUDANG, gd.NAMA_GUDANG AS ASAL_GUDANG, gt.NAMA_GUDANG AS TUJUAN_GUDANG, ' .
                'mg.QTY, mg.REF_TRANSAKSI, mg.KETERANGAN'
            )
            ->join('master_barang mb', 'mb.ID_BARANG = mg.ID_BARANG')
            ->join('master_gudang gd', 'gd.ID_GUDANG = mg.DARI_GUDANG', 'left')
            ->join('master_gudang gt', 'gt.ID_GUDANG = mg.KE_GUDANG', 'left')
            ->orderBy('mg.ID_MUTASI', 'DESC');

        return DataTable::of($builder)
            ->add('ASAL', static function ($row) {
                return (int) $row->DARI_GUDANG === 0 ? 'Customer' : $row->ASAL_GUDANG;
            })
            ->add('TUJUAN', static function ($row) {
                return (int) $row->KE_GUDANG === 0 ? 'Supplier / Klaim' : $row->TUJUAN_GUDANG;
            })
            ->toJson(true);
    }

    public function cetakTandaTerima(string $noMutasi)
    {
        $mutasi = \Config\Database::connect()->table('mutasi_gudang mg')
            ->select(
                'mg.NO_MUTASI, mg.TANGGAL_MUTASI, mg.DARI_GUDANG, mg.KE_GUDANG, mg.QTY, ' .
                'mg.REF_TRANSAKSI, mg.KETERANGAN, mb.ID_BARANG, mb.NAMA_BARANG, mb.SATUAN, ' .
                'gd.NAMA_GUDANG AS GUDANG_ASAL, gt.NAMA_GUDANG AS GUDANG_TUJUAN, l.NAMA_LOGIN'
            )
            ->join('master_barang mb', 'mb.ID_BARANG = mg.ID_BARANG')
            ->join('master_gudang gd', 'gd.ID_GUDANG = mg.DARI_GUDANG', 'left')
            ->join('master_gudang gt', 'gt.ID_GUDANG = mg.KE_GUDANG', 'left')
            ->join('login l', 'l.ID_LOGIN = mg.ID_LOGIN', 'left')
            ->where('mg.NO_MUTASI', $noMutasi)
            ->get()
            ->getRowArray();

        if (!$mutasi) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Tanda terima mutasi tidak ditemukan.');
        }

        $mutasi['ASAL'] = (int) $mutasi['DARI_GUDANG'] === 0
            ? 'Customer'
            : ($mutasi['GUDANG_ASAL'] ?? '-');
        $mutasi['TUJUAN'] = (int) $mutasi['KE_GUDANG'] === 0
            ? 'Supplier / Klaim'
            : ($mutasi['GUDANG_TUJUAN'] ?? '-');

        return view('/master/printTandaTerimaMutasi', [
            'tittle' => 'Tanda Terima Mutasi ' . $mutasi['NO_MUTASI'],
            'mutasi' => $mutasi,
        ]);
    }

    public function sinkronisasiStok()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON([
                'status' => 'error',
                'message' => 'Akses AJAX diperlukan.',
            ]);
        }
        if (is_periode_locked(date('Y-m-d'))) {
            return $this->response->setStatusCode(409)->setJSON(['status' => 'error', 'message' => get_lock_message(date('Y-m-d'))]);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $countRow = $db->query('SELECT COUNT(*) AS TOTAL_BARANG FROM master_barang')->getRowArray();
            $totalBarang = (int) ($countRow['TOTAL_BARANG'] ?? 0);

            $syncReference = 'SYNC-' . date('YmdHis');
            $loginId = session('ID_LOGIN');
            $ledgerSync = $db->query(
                "INSERT INTO kartu_stok
                    (TANGGAL, ID_BARANG, ID_GUDANG, JENIS_MUTASI, REF_NO, STOK_AWAL, QTY_MASUK,
                     QTY_KELUAR, STOK_AKHIR, HARGA_MODAL, KETERANGAN, ID_LOGIN)
                 SELECT NOW(), mb.ID_BARANG, 1, 'KOREKSI', ?, COALESCE(sg.STOK, 0),
                        GREATEST(COALESCE(mb.STOK, 0) - COALESCE(sg.STOK, 0), 0),
                        GREATEST(COALESCE(sg.STOK, 0) - COALESCE(mb.STOK, 0), 0),
                        COALESCE(mb.STOK, 0), COALESCE(mb.HARGA_BELI_MASTER, 0),
                        'Sinkronisasi stok master barang', ?
                 FROM master_barang mb
                 LEFT JOIN stok_gudang sg ON sg.ID_BARANG = mb.ID_BARANG AND sg.ID_GUDANG = 1
                 WHERE COALESCE(sg.STOK, 0) <> COALESCE(mb.STOK, 0)",
                [$syncReference, is_scalar($loginId) ? (int) $loginId : null]
            );
            if ($ledgerSync === false || $db->transStatus() === false) {
                throw new \RuntimeException('Gagal mencatat koreksi sinkronisasi ke kartu stok.');
            }

            $stockSync = $db->query(
                'INSERT INTO stok_gudang (ID_BARANG, ID_GUDANG, STOK)
                 SELECT ID_BARANG, 1, COALESCE(STOK, 0) FROM master_barang WHERE 1 = 1
                 ON DUPLICATE KEY UPDATE STOK = VALUES(STOK)'
            );
            if ($stockSync === false || $db->transStatus() === false) {
                throw new \RuntimeException('Sinkronisasi stok gudang utama gagal.');
            }

            $valuationSync = $db->query(
                'UPDATE master_barang
                 SET G_TOTAL = COALESCE(HARGA_BELI_MASTER, 0) * COALESCE(STOK, 0)'
            );
            if ($valuationSync === false || $db->transStatus() === false) {
                throw new \RuntimeException('Perhitungan ulang valuasi stok master gagal.');
            }

            if (!$db->transComplete() || $db->transStatus() === false) {
                throw new \RuntimeException('Transaksi sinkronisasi stok gagal diselesaikan.');
            }

            log_aktivitas('master_gudang', 'MUTASI', $syncReference, 'Sinkronisasi stok gudang utama', null, ['total_barang' => $totalBarang]);
            return $this->response->setJSON([
                'status' => 'success',
                'message' => 'Sinkronisasi Gudang Utama berhasil.',
                'total_barang' => (int) $totalBarang,
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Sinkronisasi stok gudang gagal: {message}', [
                'message' => $e->getMessage(),
            ]);

            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'Sinkronisasi stok gagal. Periksa log aplikasi untuk detail.',
            ]);
        }
    }

    public function cariBarang()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['results' => []]);
        }

        $termValue = $this->request->getPost('q');
        $term = is_scalar($termValue) ? trim((string) $termValue) : '';
        $builder = \Config\Database::connect()->table('master_barang')
            ->select('ID_BARANG, NAMA_BARANG')
            ->orderBy('NAMA_BARANG', 'ASC')
            ->limit(20);

        if ($term !== '') {
            $builder->groupStart()
                ->like('ID_BARANG', $term)
                ->orLike('NAMA_BARANG', $term)
                ->groupEnd();
        }

        $results = [];
        foreach ($builder->get()->getResultArray() as $row) {
            $results[] = [
                'id' => (string) $row['ID_BARANG'],
                'text' => $row['ID_BARANG'] . ' - ' . $row['NAMA_BARANG'],
            ];
        }

        return $this->response->setJSON(['results' => $results]);
    }

    public function simpanMutasi()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses AJAX diperlukan.']);
        }

        $processes = [
            'utama_ke_retur' => ['from' => 1, 'to' => 2, 'sync_main' => true],
            'retur_ke_utama' => ['from' => 2, 'to' => 1, 'sync_main' => true],
            'utama_ke_inventaris' => ['from' => 1, 'to' => 3, 'sync_main' => true, 'asset_mutation' => true],
            'customer_ke_retur' => ['from' => 0, 'to' => 2, 'sync_main' => false],
            'klaim_supplier' => ['from' => 2, 'to' => 0, 'sync_main' => false],
        ];
        $process = $this->request->getPost('jenis_proses');
        $itemId = $this->request->getPost('id_barang');
        $quantityValue = $this->request->getPost('qty');
        $quantity = is_scalar($quantityValue)
            ? filter_var($quantityValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            : false;
        $dateValuePost = $this->request->getPost('tanggal_mutasi');
        $refValue = $this->request->getPost('ref_transaksi');
        $descriptionValue = $this->request->getPost('keterangan');
        $date = is_string($dateValuePost) ? trim($dateValuePost) : '';
        $dateValue = \DateTime::createFromFormat('!Y-m-d', $date);
        $ref = is_string($refValue) ? trim($refValue) : '';
        $description = is_string($descriptionValue) ? trim($descriptionValue) : '';

        if (
            !is_string($process) || !isset($processes[$process])
            || !is_string($itemId) || trim($itemId) === ''
            || !is_string($dateValuePost)
            || (!is_string($refValue) && $refValue !== null)
            || (!is_string($descriptionValue) && $descriptionValue !== null)
            || $quantity === false
            || !$dateValue || $dateValue->format('Y-m-d') !== $date
            || strlen($ref) > 100 || strlen($description) > 255
        ) {
            return $this->response->setStatusCode(422)->setJSON([
                'status' => 'error',
                'message' => 'Jenis proses, barang, tanggal, jumlah, atau keterangan tidak valid.',
            ]);
        }

        $itemId = trim($itemId);
        $quantity = (int) $quantity;
        if (is_periode_locked($date)) {
            return $this->response->setStatusCode(409)->setJSON(['status' => 'error', 'message' => get_lock_message($date)]);
        }
        $processConfig = $processes[$process];
        $db = \Config\Database::connect();
        $lockName = 'mutasi_gudang_' . str_replace('-', '', $date);
        $lockAcquired = false;
        $db->transStart();

        try {
            $lock = $db->query('SELECT GET_LOCK(?, 10) AS locked', [$lockName])->getRowArray();
            if ((int) ($lock['locked'] ?? 0) !== 1) {
                throw new \RuntimeException('Tidak dapat mengunci nomor mutasi. Silakan coba kembali.');
            }
            $lockAcquired = true;

            $barang = $db->query(
                'SELECT ID_BARANG, STOK, HARGA_BELI_MASTER FROM master_barang WHERE ID_BARANG = ? FOR UPDATE',
                [$itemId]
            )->getRowArray();
            if (!$barang) {
                throw new \InvalidArgumentException('Barang tidak ditemukan pada master barang.');
            }

            $stock = [];
            foreach (array_unique(array_filter([$processConfig['from'], $processConfig['to']])) as $warehouseId) {
                $db->query(
                    'INSERT INTO stok_gudang (ID_BARANG, ID_GUDANG, STOK) VALUES (?, ?, 0) ' .
                    'ON DUPLICATE KEY UPDATE STOK = STOK',
                    [$itemId, (int) $warehouseId]
                );
                $stockRow = $db->query(
                    'SELECT STOK FROM stok_gudang WHERE ID_BARANG = ? AND ID_GUDANG = ? FOR UPDATE',
                    [$itemId, (int) $warehouseId]
                )->getRowArray();
                $stock[(int) $warehouseId] = (int) ($stockRow['STOK'] ?? 0);
            }

            $fromWarehouse = (int) $processConfig['from'];
            $toWarehouse = (int) $processConfig['to'];
            if ($fromWarehouse > 0 && $stock[$fromWarehouse] < (int) $quantity) {
                throw new \DomainException(
                    'Stok gudang asal tidak mencukupi. Stok tersedia: ' . $stock[$fromWarehouse] . '.'
                );
            }

            $stockBefore = $stock;
            if ($fromWarehouse > 0) {
                $stock[$fromWarehouse] = (int) $stock[$fromWarehouse] - (int) $quantity;
                if (!$db->table('stok_gudang')
                    ->where('ID_BARANG', $itemId)
                    ->where('ID_GUDANG', $fromWarehouse)
                    ->update(['STOK' => (int) $stock[$fromWarehouse]])) {
                    throw new \RuntimeException('Gagal mengurangi stok gudang asal.');
                }
            }

            if ($toWarehouse > 0) {
                $destinationStock = (int) ($stock[$toWarehouse] ?? 0);
                $stock[$toWarehouse] = (int) $destinationStock + (int) $quantity;
                if (!$db->table('stok_gudang')
                    ->where('ID_BARANG', $itemId)
                    ->where('ID_GUDANG', $toWarehouse)
                    ->update(['STOK' => (int) $stock[$toWarehouse]])) {
                    throw new \RuntimeException('Gagal menambahkan stok gudang tujuan.');
                }
            }

            if ($processConfig['sync_main']) {
                $mainStock = (int) ($stock[1] ?? 0);
                $mainValue = (float) ($barang['HARGA_BELI_MASTER'] ?? 0);
                if (!$db->table('master_barang')->where('ID_BARANG', $itemId)->update([
                    'STOK' => (int) $mainStock,
                    'G_TOTAL' => (float) ($mainValue * (int) $mainStock),
                ])) {
                    throw new \RuntimeException('Gagal menyinkronkan stok gudang utama ke master barang.');
                }
            }

            $sequence = $db->query(
                "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(NO_MUTASI, '-', -1) AS UNSIGNED)), 0) AS sequence_no
                 FROM mutasi_gudang WHERE TANGGAL_MUTASI = ?",
                [$date]
            )->getRowArray();
            $nextSequence = (int) ($sequence['sequence_no'] ?? 0) + (int) 1;
            $mutationNumber = 'MT-' . str_replace('-', '', $date) . '-' . str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
            $loginId = session('ID_LOGIN');

            if (!$db->table('mutasi_gudang')->insert([
                'NO_MUTASI' => $mutationNumber,
                'TANGGAL_MUTASI' => $date,
                'ID_BARANG' => $itemId,
                'DARI_GUDANG' => (int) $processConfig['from'],
                'KE_GUDANG' => (int) $processConfig['to'],
                'QTY' => (int) $quantity,
                'REF_TRANSAKSI' => $ref !== '' ? $ref : null,
                'KETERANGAN' => $description !== '' ? $description : null,
                'ID_LOGIN' => is_scalar($loginId) ? (int) $loginId : null,
            ])) {
                throw new \RuntimeException('Gagal menyimpan catatan audit mutasi.');
            }

            $ledgerEntries = [];
            if ($fromWarehouse > 0) {
                $ledgerEntries[] = [
                    'warehouse' => $fromWarehouse,
                    'movement' => $toWarehouse === 0 ? 'KLAIM_SUPP' : 'MUTASI_KELUAR',
                    'incoming' => 0,
                    'outgoing' => (int) $quantity,
                ];
            }
            if ($toWarehouse > 0) {
                $ledgerEntries[] = [
                    'warehouse' => $toWarehouse,
                    'movement' => $fromWarehouse === 0 ? 'RETUR_CUST' : 'MUTASI_MASUK',
                    'incoming' => (int) $quantity,
                    'outgoing' => 0,
                ];
            }

            foreach ($ledgerEntries as $entry) {
                $warehouse = (int) $entry['warehouse'];
                if (!$db->table('kartu_stok')->insert([
                    'ID_BARANG' => $itemId,
                    'ID_GUDANG' => $warehouse,
                    'JENIS_MUTASI' => $entry['movement'],
                    'REF_NO' => $mutationNumber,
                    'STOK_AWAL' => (int) ($stockBefore[$warehouse] ?? 0),
                    'QTY_MASUK' => (int) $entry['incoming'],
                    'QTY_KELUAR' => (int) $entry['outgoing'],
                    'STOK_AKHIR' => (int) ($stock[$warehouse] ?? 0),
                    'HARGA_MODAL' => (float) ($barang['HARGA_BELI_MASTER'] ?? 0),
                    'KETERANGAN' => $description !== '' ? $description : 'Mutasi gudang',
                    'ID_LOGIN' => is_scalar($loginId) ? (int) $loginId : null,
                ])) {
                    throw new \RuntimeException('Gagal mencatat mutasi gudang ke kartu stok.');
                }
            }

            if (!empty($processConfig['asset_mutation'])) {
                $prefix = 'AST-' . str_replace('-', '', substr($date, 0, 7));
                $sequenceRow = $db->query(
                    "SELECT COALESCE(MAX(CAST(SUBSTRING(KODE_ASET,-3) AS UNSIGNED)),0) AS max_seq
                     FROM aset_inventaris WHERE KODE_ASET LIKE ?",
                    [$prefix . '-%']
                )->getRowArray();
                $sequence = (int) ($sequenceRow['max_seq'] ?? 0);
                $assetNameRow = $db->table('master_barang mb')
                    ->select('mb.NAMA_BARANG,k.KATEGORI')
                    ->join('kategori k','k.ID_KATEGORI=mb.ID_KATEGORI','left')
                    ->where('mb.ID_BARANG',$itemId)
                    ->get()
                    ->getRowArray();
                for ($unit = 1; $unit <= $quantity; $unit++) {
                    $sequence++;
                    $db->table('aset_inventaris')->insert([
                        'KODE_ASET' => $prefix . '-' . str_pad((string) $sequence,3,'0',STR_PAD_LEFT),
                        'ID_BARANG' => $itemId,
                        'ID_BELI' => null,
                        'ID_SUPP' => null,
                        'ID_GUDANG' => 3,
                        'NAMA_ASET' => (string) ($assetNameRow['NAMA_BARANG'] ?? $itemId),
                        'KATEGORI_ASET' => trim((string) ($assetNameRow['KATEGORI'] ?? '')) ?: null,
                        'TGL_PEROLEHAN' => $date,
                        'HARGA_PEROLEHAN' => (float) ($barang['HARGA_BELI_MASTER'] ?? 0),
                        'SUMBER_ASET' => 'MUTASI_UTAMA',
                        'MASA_MANFAAT_BULAN' => 48,
                        'NILAI_RESIDU' => 0.0,
                        'KONDISI' => 'BAIK',
                        'STATUS_ASET' => 'AKTIF',
                        'ID_LOGIN' => is_scalar($loginId) ? (int) $loginId : null,
                    ]);
                }
            }

            $completed = $db->transComplete();
            if (!$completed || $db->transStatus() === false) {
                throw new \RuntimeException('Transaksi mutasi gagal disimpan.');
            }

            log_aktivitas('master_gudang', 'MUTASI', $mutationNumber, 'Mutasi stok gudang: ' . $description, null, [
                'ID_BARANG' => $itemId,
                'TANGGAL_MUTASI' => $date,
                'DARI_GUDANG' => $processConfig['from'],
                'KE_GUDANG' => $processConfig['to'],
                'QTY' => $quantity,
                'REF_TRANSAKSI' => $ref,
            ]);
            return $this->response->setJSON([
                'status' => 'success',
                'message' => 'Mutasi berhasil disimpan.',
                'no_mutasi' => $mutationNumber,
            ]);
        } catch (\DomainException $e) {
            $db->transRollback();
            return $this->response->setStatusCode(409)->setJSON([
                'status' => 'error',
                'message' => $e->getMessage(),
            ]);
        } catch (\InvalidArgumentException $e) {
            $db->transRollback();
            return $this->response->setStatusCode(404)->setJSON([
                'status' => 'error',
                'message' => $e->getMessage(),
            ]);
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Mutasi gudang gagal: {message}', ['message' => $e->getMessage()]);

            return $this->response->setStatusCode(500)->setJSON([
                'status' => 'error',
                'message' => 'Mutasi gagal disimpan. Periksa log aplikasi untuk detail.',
            ]);
        } finally {
            if ($lockAcquired) {
                $db->query('SELECT RELEASE_LOCK(?)', [$lockName]);
            }
        }
    }

    public function inventarisData()
    {
        if (!$this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Akses AJAX diperlukan.']);
        }
        $db = \Config\Database::connect();
        $isSuper = strtolower(trim((string) session()->get('LEVEL'))) === 'super';
        $columns = 'ID_ASET,KODE_ASET,NAMA_ASET,KATEGORI_ASET,SERIAL_NUMBER,TGL_PEROLEHAN,LOKASI_PENEMPATAN,PIC_PENGGUNA,KONDISI,STATUS_ASET,CREATED_AT';
        if ($isSuper) {
            $columns .= ',HARGA_PEROLEHAN,MASA_MANFAAT_BULAN,NILAI_RESIDU';
        }
        $builder = $db->table('aset_inventaris')
            ->select($columns)
            ->orderBy('CREATED_AT', 'DESC');

        $kategori = trim((string) $this->request->getPost('kategori'));
        $lokasi = trim((string) $this->request->getPost('lokasi'));
        $kondisi = trim((string) $this->request->getPost('kondisi'));
        $status = trim((string) $this->request->getPost('status'));
        if ($kategori !== '') $builder->where('KATEGORI_ASET', $kategori);
        if ($lokasi !== '') $builder->like('LOKASI_PENEMPATAN', $lokasi);
        if (in_array($kondisi, ['BAIK','RUSAK_RINGAN','RUSAK_BERAT','HILANG','DIJUAL_DIHAPUS'], true)) $builder->where('KONDISI', $kondisi);
        if (in_array($status, ['AKTIF','DISPOSED'], true)) $builder->where('STATUS_ASET', $status);

        $today = new \DateTimeImmutable(date('Y-m-d'));
        return DataTable::of($builder)->add('AKUMULASI_PENYUSUTAN', function ($row) use ($today, $isSuper) {
            if (!$isSuper) return '';
            $harga = (float) ($row->HARGA_PEROLEHAN ?? 0);
            $residu = (float) ($row->NILAI_RESIDU ?? 0);
            $masa = (int) ($row->MASA_MANFAAT_BULAN ?? 0);
            $perolehan = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $row->TGL_PEROLEHAN);
            $bulan = 0;
            if ($perolehan) {
                $bulan = max(0, ((int) $today->format('Y') - (int) $perolehan->format('Y')) * 12 + ((int) $today->format('m') - (int) $perolehan->format('m')));
            }
            if ($masa <= 0 || $harga <= $residu) return 0.0;
            $beban = ($harga - $residu) / (float) $masa;
            return min($beban * (float) $bulan, $harga - $residu);
        })->add('NILAI_BUKU', function ($row) use ($today, $isSuper) {
            if (!$isSuper) return '';
            $harga = (float) ($row->HARGA_PEROLEHAN ?? 0);
            $residu = (float) ($row->NILAI_RESIDU ?? 0);
            $masa = (int) ($row->MASA_MANFAAT_BULAN ?? 0);
            if ($masa <= 0 || $harga <= $residu) return $harga;
            $perolehan = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $row->TGL_PEROLEHAN);
            $bulan = $perolehan ? max(0, ((int) $today->format('Y') - (int) $perolehan->format('Y')) * 12 + ((int) $today->format('m') - (int) $perolehan->format('m'))) : 0;
            $akumulasi = min((($harga - $residu) / (float) $masa) * (float) $bulan, $harga - $residu);
            return $harga - $akumulasi;
        })->add('aksi', function ($row) use ($isSuper) {
            $actions = '<button class="btn btn-sm btn-warning btn-edit-aset" data-id="' . (int) $row->ID_ASET . '"><i class="mdi mdi-pencil"></i></button> ';
            $actions .= '<a class="btn btn-sm btn-secondary" target="_blank" href="/master-gudang/inventaris/cetak/' . (int) $row->ID_ASET . '"><i class="mdi mdi-printer"></i></a>';
            if ($isSuper && $row->STATUS_ASET === 'AKTIF') {
                $actions .= ' <button class="btn btn-sm btn-danger btn-dispose-aset" data-id="' . (int) $row->ID_ASET . '"><i class="mdi mdi-delete"></i></button>';
            }
            return $actions;
        })->toJson(true);
    }

    public function editInventaris()
    {
        if (!$this->request->isAJAX()) return $this->response->setStatusCode(403)->setJSON(['status'=>'error','message'=>'Akses AJAX diperlukan.']);
        $id = (int) $this->request->getPost('id');
        $db = \Config\Database::connect();
        $old = $db->table('aset_inventaris')->where('ID_ASET',$id)->get()->getRowArray();
        if (!$old) return $this->response->setStatusCode(404)->setJSON(['status'=>'error','message'=>'Aset tidak ditemukan.']);
        if (strtolower(trim((string) $this->request->getPost('mode'))) === 'get') {
            return $this->response->setJSON($old);
        }
        $masa = is_numeric($this->request->getPost('masa_manfaat')) ? max(0,(int)$this->request->getPost('masa_manfaat')) : 48;
        $residu = is_numeric($this->request->getPost('nilai_residu')) ? (float)$this->request->getPost('nilai_residu') : 0.0;
        $data = [
            'LOKASI_PENEMPATAN' => trim((string)$this->request->getPost('lokasi')) ?: null,
            'PIC_PENGGUNA' => trim((string)$this->request->getPost('pic')) ?: null,
            'SERIAL_NUMBER' => trim((string)$this->request->getPost('serial')) ?: null,
            'KONDISI' => (string)$this->request->getPost('kondisi'),
            'MASA_MANFAAT_BULAN' => $masa,
            'NILAI_RESIDU' => max(0.0,$residu),
            'KETERANGAN' => trim((string)$this->request->getPost('keterangan')) ?: null,
            'UPDATED_AT' => date('Y-m-d H:i:s'),
        ];
        $allowed = ['BAIK','RUSAK_RINGAN','RUSAK_BERAT','HILANG','DIJUAL_DIHAPUS'];
        if (!in_array($data['KONDISI'],$allowed,true)) $data['KONDISI']=$old['KONDISI'];
        $db->table('aset_inventaris')->where('ID_ASET',$id)->update($data);
        if (function_exists('log_aktivitas')) log_aktivitas('inventaris','UPDATE',(string)$id,'Mengubah detail aset',$old,$data);
        return $this->response->setJSON(['status'=>'success','message'=>'Detail aset berhasil diperbarui.']);
    }

    public function disposeInventaris()
    {
        if (strtolower(trim((string) session()->get('LEVEL'))) !== 'super') return $this->response->setStatusCode(403)->setJSON(['status'=>'error','message'=>'Hanya super yang dapat dispose aset.']);
        $id = (int) $this->request->getPost('id');
        $kondisi = (string) $this->request->getPost('kondisi');
        $allowed = ['RUSAK_BERAT','HILANG','DIJUAL_DIHAPUS'];
        if (!in_array($kondisi,$allowed,true)) return $this->response->setStatusCode(422)->setJSON(['status'=>'error','message'=>'Kondisi dispose tidak valid.']);
        $date = date('Y-m-d');
        if (function_exists('is_periode_locked') && is_periode_locked($date)) return $this->response->setStatusCode(409)->setJSON(['status'=>'error','message'=>'Periode tertutup.']);
        $db = \Config\Database::connect();
        $db->transStart();
        $asset = $db->table('aset_inventaris')->where('ID_ASET',$id)->where('STATUS_ASET','AKTIF')->get()->getRowArray();
        if (!$asset) { $db->transRollback(); return $this->response->setStatusCode(404)->setJSON(['status'=>'error','message'=>'Aset aktif tidak ditemukan.']); }
        $stock = $db->table('stok_gudang')->select('STOK')->where('ID_BARANG',$asset['ID_BARANG'])->where('ID_GUDANG',3)->get()->getRowArray();
        $before=(int)($stock['STOK']??0); $after=max(0,$before-1);
        $db->table('aset_inventaris')->where('ID_ASET',$id)->update(['STATUS_ASET'=>'DISPOSED','TGL_DISPOSE'=>$date,'KONDISI'=>$kondisi,'UPDATED_AT'=>date('Y-m-d H:i:s')]);
        $db->query(
            'INSERT INTO stok_gudang (ID_BARANG,ID_GUDANG,STOK) VALUES (?,3,?) ON DUPLICATE KEY UPDATE STOK=VALUES(STOK)',
            [$asset['ID_BARANG'],$after]
        );
        $db->table('kartu_stok')->insert(['ID_BARANG'=>$asset['ID_BARANG'],'ID_GUDANG'=>3,'JENIS_MUTASI'=>'KOREKSI','REF_NO'=>'DISPOSE-'.$asset['KODE_ASET'],'STOK_AWAL'=>$before,'QTY_MASUK'=>0,'QTY_KELUAR'=>1,'STOK_AKHIR'=>$after,'HARGA_MODAL'=>(float)$asset['HARGA_PEROLEHAN'],'KETERANGAN'=>'Dispose aset inventaris','ID_LOGIN'=>is_scalar(session('ID_LOGIN'))?(int)session('ID_LOGIN'):null]);
        $db->transComplete();
        if (function_exists('log_aktivitas')) log_aktivitas('inventaris','DISPOSE',(string)$id,'Dispose aset inventaris',$asset,['STATUS_ASET'=>'DISPOSED','TGL_DISPOSE'=>$date,'KONDISI'=>$kondisi]);
        return $this->response->setJSON(['status'=>'success','message'=>'Aset berhasil disposed.']);
    }

    public function saldoAwalInventaris()
    {
        if (strtolower(trim((string) session()->get('LEVEL'))) !== 'super') return $this->response->setStatusCode(403)->setJSON(['status'=>'error','message'=>'Hanya super yang dapat input saldo awal aset.']);
        $db = \Config\Database::connect();
        $idBarang=trim((string)$this->request->getPost('id_barang'));
        $qty=is_numeric($this->request->getPost('qty'))?(int)$this->request->getPost('qty'):0;
        $harga=is_numeric($this->request->getPost('harga_perolehan'))?(float)$this->request->getPost('harga_perolehan'):0.0;
        $tanggal=(string)$this->request->getPost('tanggal_perolehan');
        $barang=$db->table('master_barang mb')->select('mb.NAMA_BARANG,k.KATEGORI')->join('kategori k','k.ID_KATEGORI=mb.ID_KATEGORI','left')->where('mb.ID_BARANG',$idBarang)->get()->getRowArray();
        if (!$barang || $qty<1 || $tanggal==='') return $this->response->setStatusCode(422)->setJSON(['status'=>'error','message'=>'Barang, jumlah, dan tanggal perolehan wajib valid.']);
        $db->transStart();
        $stock=$db->table('stok_gudang')->select('STOK')->where('ID_BARANG',$idBarang)->where('ID_GUDANG',3)->get()->getRowArray();
        $before=(int)($stock['STOK']??0); $after=$before+$qty;
        $db->query(
            'INSERT INTO stok_gudang (ID_BARANG,ID_GUDANG,STOK) VALUES (?,3,?) ON DUPLICATE KEY UPDATE STOK=VALUES(STOK)',
            [$idBarang,$after]
        );
        $prefix='AST-'.str_replace('-','',substr($tanggal,0,7));
        $seqRow=$db->query("SELECT COALESCE(MAX(CAST(SUBSTRING(KODE_ASET,-3) AS UNSIGNED)),0) AS max_seq FROM aset_inventaris WHERE KODE_ASET LIKE ?",[$prefix.'-%'])->getRowArray();
        $seq=(int)($seqRow['max_seq']??0);
        for($i=1;$i<=$qty;$i++){ $seq++; $db->table('aset_inventaris')->insert(['KODE_ASET'=>$prefix.'-'.str_pad((string)$seq,3,'0',STR_PAD_LEFT),'ID_BARANG'=>$idBarang,'ID_GUDANG'=>3,'NAMA_ASET'=>(string)$barang['NAMA_BARANG'],'KATEGORI_ASET'=>trim((string)$barang['KATEGORI'])?:null,'TGL_PEROLEHAN'=>$tanggal,'HARGA_PEROLEHAN'=>$harga,'SUMBER_ASET'=>'SALDO_AWAL','MASA_MANFAAT_BULAN'=>48,'NILAI_RESIDU'=>0,'LOKASI_PENEMPATAN'=>trim((string)$this->request->getPost('lokasi'))?:null,'PIC_PENGGUNA'=>trim((string)$this->request->getPost('pic'))?:null,'KONDISI'=>'BAIK','STATUS_ASET'=>'AKTIF','ID_LOGIN'=>is_scalar(session('ID_LOGIN'))?(int)session('ID_LOGIN'):null]); }
        $db->table('kartu_stok')->insert(['ID_BARANG'=>$idBarang,'ID_GUDANG'=>3,'JENIS_MUTASI'=>'SALDO_AWAL','REF_NO'=>'SALDO-AWAL-'.date('YmdHis'),'STOK_AWAL'=>$before,'QTY_MASUK'=>$qty,'QTY_KELUAR'=>0,'STOK_AKHIR'=>$after,'HARGA_MODAL'=>$harga,'KETERANGAN'=>'Input saldo awal aset','ID_LOGIN'=>is_scalar(session('ID_LOGIN'))?(int)session('ID_LOGIN'):null]);
        $db->transComplete();
        if (function_exists('log_aktivitas')) log_aktivitas('inventaris','CREATE','SALDO-AWAL','Input saldo awal aset',null,['ID_BARANG'=>$idBarang,'QTY'=>$qty]);
        return $this->response->setJSON(['status'=>'success','message'=>'Saldo awal aset berhasil ditambahkan.']);
    }

    public function cetakAset(int $id)
    {
        $asset = \Config\Database::connect()->table('aset_inventaris')->where('ID_ASET',$id)->get()->getRowArray();
        if (!$asset) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Aset tidak ditemukan.');
        return view('/master/printAsetInventaris',['tittle'=>'Cetak Label Aset','aset'=>$asset]);
    }
}
