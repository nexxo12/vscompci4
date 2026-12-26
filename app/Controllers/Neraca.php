<?php

namespace App\Controllers;

use App\Models\Pembelian;
use App\Models\Masterbarang;
use App\Models\Supplier;
use App\Models\InvPenjualan;
use App\Models\Customer;
use App\Models\Listpenjualan;
use App\Models\PenjualanModel;
use App\Models\Garansi;
use App\Models\BukuKas;
use App\Models\Karyawan;
use App\Models\Jabatan;
use App\Models\GajiKaryawan;
use App\Models\NeracaModel;
use CodeIgniter\Exceptions\AlertError;
use \Hermawan\DataTables\DataTable;

class Neraca extends BaseController
{
	protected Pembelian $pembelian;
	protected Masterbarang $masterbarang;
	protected Supplier $supplier;
	protected InvPenjualan $inv_pj;
	protected Customer $customer;
	protected Listpenjualan $list_pj;
	protected PenjualanModel $penjualanID;
	protected Garansi $garansi;
	protected BukuKas $bukukas;
	protected Karyawan $karyawan;
	protected Jabatan $jabatan;
	protected GajiKaryawan $gajikaryawan;
	protected NeracaModel $neracaModel;
	public function __construct()
	{
		$this->pembelian = new Pembelian();
		$this->masterbarang = new Masterbarang();
		$this->supplier = new Supplier();
		$this->inv_pj = new InvPenjualan();
		$this->customer = new Customer();
		$this->list_pj = new Listpenjualan();
		$this->penjualanID = new PenjualanModel();
		$this->garansi = new Garansi();
		$this->bukukas = new BukuKas();
		$this->karyawan = new Karyawan();
		$this->jabatan = new Jabatan();
		$this->gajikaryawan = new GajiKaryawan();
		$this->neracaModel = new NeracaModel();
	}

	public function neraca()
	{
		$tanggalDefault = date('Y-m-d');
		$autoData       = $this->neracaModel->hitungPosisiOtomatis($tanggalDefault);

		$data = [
			'tittle'          => 'Laporan Neraca PT Vinorious Sukses Komputindo',
			'tanggal_default' => $tanggalDefault,
			'auto'            => $autoData,
		];
		return view('/finance/neraca', $data);
	}

	// 2. Endpoint AJAX: Tarik perhitungan otomatis saat Tanggal Cut-Off diubah
	public function preview_otomatis()
	{
		if ($this->request->isAJAX()) {
			$tanggalCutoff = $this->request->getPost('tanggal_cutoff') ?: date('Y-m-d');

			// Cek apakah tanggal cut-off ini sudah pernah disimpan sebelumnya
			$existing = $this->neracaModel->where('tanggal_cutoff', $tanggalCutoff)->first();
			$auto     = $this->neracaModel->hitungPosisiOtomatis($tanggalCutoff);

			return $this->response->setJSON([
				'status'   => 'success',
				'existing' => $existing,
				'auto'     => $auto,
			]);
		}
	}

	// 3. Simpan atau Update Laporan Neraca (Draft / Terkunci)
	public function simpan()
	{
		if ($this->request->isAJAX()) {
			$idNeraca      = $this->request->getPost('id_neraca');
			$tanggalCutoff = $this->request->getPost('tanggal_cutoff');
			$periodeLabel  = trim((string) $this->request->getPost('periode_label'));
			$statusLaporan = $this->request->getPost('status_laporan') === 'Terkunci' ? 'Terkunci' : 'Draft';

			if (!$tanggalCutoff || $periodeLabel === '') {
				return $this->response->setJSON([
					'status'  => 'error',
					'message' => 'Periode laporan dan tanggal cut-off wajib diisi.',
				]);
			}

			$persediaanRmaInput = $this->request->getPost('persediaan_rma');
			if (!is_scalar($persediaanRmaInput) || !is_numeric($persediaanRmaInput) || !is_finite((float) $persediaanRmaInput)) {
				return $this->response->setStatusCode(422)->setJSON([
					'status'  => 'error',
					'message' => 'Nilai persediaan RMA / rusak wajib berupa angka. Muat ulang halaman jika kolom belum tersedia.',
				]);
			}

			// Cek jika laporan sudah berstatus Terkunci
			if (!empty($idNeraca)) {
				$lama = $this->neracaModel->find($idNeraca);
				if ($lama && $lama['status_laporan'] === 'Terkunci') {
					return $this->response->setJSON([
						'status'  => 'error',
						'message' => 'Laporan periode ini sudah DIKUNCI dan tidak dapat diubah.',
					]);
				}
			}

			$kasTunai          = (float) $this->request->getPost('kas_tunai');
			$kasBank           = (float) $this->request->getPost('kas_bank');
			$kasMarketplace    = (float) $this->request->getPost('kas_marketplace');
			$piutangUsaha      = (float) $this->request->getPost('piutang_usaha');
			$persediaan        = (float) $this->request->getPost('persediaan_barang');
			$persediaanRma     = (float) $persediaanRmaInput;
			$biayaDimuka       = (float) $this->request->getPost('biaya_dibayar_dimuka');

			$asetTetap         = (float) $this->request->getPost('aset_tetap');
			$akumPenyusutan    = (float) $this->request->getPost('akumulasi_penyusutan');

			$utangUsaha        = (float) $this->request->getPost('utang_usaha');
			$utangPajak        = (float) $this->request->getPost('utang_pajak');
			$utangBiayaOps     = (float) $this->request->getPost('utang_biaya_operasional');
			$utangPemegangSaham = (float) $this->request->getPost('utang_pemegang_saham');

			$modalDisetor      = (float) $this->request->getPost('modal_disetor');
			$labaDitahan       = (float) $this->request->getPost('laba_ditahan');
			$labaTahunBerjalan = (float) $this->request->getPost('laba_tahun_berjalan');
			$dividenInterim    = (float) $this->request->getPost('dividen_interim');

			$totalAset              = ($kasTunai + $kasBank + $kasMarketplace + $piutangUsaha + $persediaan + $persediaanRma + $biayaDimuka) + ($asetTetap - $akumPenyusutan);
			$totalLiabilitasEkuitas = ($utangUsaha + $utangPajak + $utangBiayaOps + $utangPemegangSaham)
				+ ($modalDisetor + $labaDitahan + $labaTahunBerjalan - $dividenInterim);

			// Validasi keseimbangan (Balance) khusus jika user ingin mengunci laporan
			if ($statusLaporan === 'Terkunci' && round($totalAset) !== round($totalLiabilitasEkuitas)) {
				return $this->response->setJSON([
					'status'  => 'error',
					'message' => 'Laporan belum SEIMBANG (Balance). Pastikan Total Aset sama dengan Total Liabilitas + Ekuitas sebelum mengunci laporan.',
				]);
			}

			$payload = [
				'periode_label'            => $periodeLabel,
				'tanggal_cutoff'           => $tanggalCutoff,
				'kas_tunai'                => $kasTunai,
				'kas_bank'                 => $kasBank,
				'kas_marketplace'          => $kasMarketplace,
				'piutang_usaha'            => $piutangUsaha,
				'persediaan_barang'        => $persediaan,
				'persediaan_rma'           => $persediaanRma,
				'biaya_dibayar_dimuka'     => $biayaDimuka,
				'aset_tetap'               => $asetTetap,
				'akumulasi_penyusutan'     => $akumPenyusutan,
				'utang_usaha'              => $utangUsaha,
				'utang_pajak'              => $utangPajak,
				'utang_biaya_operasional'  => $utangBiayaOps,
				'utang_pemegang_saham'     => $utangPemegangSaham,
				'modal_disetor'            => $modalDisetor,
				'laba_ditahan'             => $labaDitahan,
				'laba_tahun_berjalan'      => $labaTahunBerjalan,
				'dividen_interim'          => $dividenInterim,
				'total_aset'               => $totalAset,
				'total_liabilitas_ekuitas' => $totalLiabilitasEkuitas,
				'catatan'                  => trim((string) $this->request->getPost('catatan')),
				'status_laporan'           => $statusLaporan,
			];

			// Jika tanggal_cutoff sudah ada di DB, lakukan update; jika belum, insert baru
			$cekTanggal = $this->neracaModel->where('tanggal_cutoff', $tanggalCutoff)->first();
			if ($cekTanggal) {
				if ($cekTanggal['status_laporan'] === 'Terkunci') {
					return $this->response->setJSON([
						'status'  => 'error',
						'message' => 'Laporan pada tanggal tersebut sudah DIKUNCI.',
					]);
				}
				$this->neracaModel->update($cekTanggal['id_neraca'], $payload);
				$savedId = $cekTanggal['id_neraca'];
			} else {
				$this->neracaModel->insert($payload);
				$savedId = $this->neracaModel->getInsertID();
			}

			return $this->response->setJSON([
				'status'    => 'success',
				'id_neraca' => $savedId,
				'message'   => $statusLaporan === 'Terkunci'
					? 'Laporan Neraca berhasil DIKUNCI sebagai arsip resmi.'
					: 'Draft Laporan Neraca berhasil disimpan.',
			]);
		}
	}

	// 4. DataTables Hermawan: Riwayat Laporan Neraca Tersimpan
	public function viewdata_neraca()
	{
		if ($this->request->isAJAX()) {
			$db      = \Config\Database::connect();
			$builder = $db->table('neraca')
				->select('id_neraca, periode_label, tanggal_cutoff, total_aset, total_liabilitas_ekuitas, status_laporan')
				->orderBy('tanggal_cutoff', 'DESC');

			return DataTable::of($builder)
				->add('action', function ($row) {
					$btnMuat  = '<button type="button" class="btn btn-info btn-sm btn-muat-neraca" data-tanggal="' . $row->tanggal_cutoff . '" title="Buka di Form"><i class="fa fa-folder-open"></i></button> ';
					$btnCetak = '<a href="' . base_url('neraca/cetak/' . $row->id_neraca) . '" target="_blank" class="btn btn-success btn-sm" title="Cetak Neraca"><i class="fa fa-print"></i></a> ';
					$btnHapus = $row->status_laporan === 'Draft'
						? '<button type="button" class="btn btn-danger btn-sm btn-hapus-neraca" data-id="' . $row->id_neraca . '" data-label="' . esc($row->periode_label) . '" title="Hapus Draft"><i class="fa fa-trash"></i></button>'
						: '';

					return $btnMuat . $btnCetak . $btnHapus;
				})
				->toJson(true);
		}
	}

	// 5. Hapus Draft Neraca (hanya untuk yang belum dikunci)
	public function hapus()
	{
		if ($this->request->isAJAX()) {
			$id   = $this->request->getPost('id');
			$data = $this->neracaModel->find($id);

			if ($data && $data['status_laporan'] === 'Terkunci') {
				return $this->response->setJSON([
					'status'  => 'error',
					'message' => 'Laporan yang sudah dikunci tidak boleh dihapus.',
				]);
			}

			$this->neracaModel->delete($id);
			return $this->response->setJSON(['status' => 'success']);
		}
	}

	// 6. Halaman Cetak Resmi A4 untuk Pelaporan AHU Online
	public function cetak($id)
	{
		$neraca = $this->neracaModel->find($id);
		if (!$neraca) {
			throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Data Neraca tidak ditemukan.');
		}

		return view('/finance/print_neraca', ['neraca' => $neraca]);
	}
}
