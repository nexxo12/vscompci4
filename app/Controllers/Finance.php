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
use CodeIgniter\Exceptions\AlertError;
use \Hermawan\DataTables\DataTable;

class Finance extends BaseController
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
	}

	// CONTROLLER PAGE FINANCE===================================
	// CONTROLLER PAGE FINANCE > KARYAWAN===================================
	public function index()
	{
		$data = [
			'tittle' => 'Karyawan - VSKomputer'
		];
		return view('/finance/karyawan', $data);
	}

	public function setting()
	{
		$data = [
			'tittle' => 'Setting Karyawan - VSKomputer',
			'jabatan' => $this->jabatan->showjabatan()
		];
		return view('/finance/setting_karyawan', $data);
	}

	public function gaji()
	{
		$data = [
			'tittle' => 'Gaji Karyawan - VSKomputer'
		];
		return view('/finance/gaji', $data);
	}

	public function addnewKaryawan()
	{
		if (!$this->request->isAJAX()) {
			return $this->response->setStatusCode(403)->setJSON([
				'status' => 'error',
				'message' => 'Permintaan tidak valid.',
			]);
		}

		$data = $this->karyawanPostData();
		if ($data === null) {
			return $this->response->setStatusCode(422)->setJSON([
				'status' => 'error',
				'message' => 'Jabatan dan nama karyawan wajib diisi.',
			]);
		}

		if (!$this->karyawan->insert($data)) {
			log_message('error', 'Gagal menambahkan data karyawan: ' . json_encode($this->karyawan->errors()));
			return $this->response->setStatusCode(500)->setJSON([
				'status' => 'error',
				'message' => 'Data karyawan gagal disimpan.',
			]);
		}

		return $this->response->setJSON([
			'status' => 'success',
			'message' => 'Data karyawan berhasil ditambahkan.',
		]);
	}

	public function getKaryawan(int $id)
	{
		$karyawan = $this->karyawan->find($id);
		if ($karyawan === null) {
			return $this->response->setStatusCode(404)->setJSON([
				'status' => 'error',
				'message' => 'Data karyawan tidak ditemukan.',
			]);
		}

		return $this->response->setJSON([
			'status' => 'success',
			'data' => $karyawan,
		]);
	}

	public function updateKaryawan(int $id)
	{
		if (!$this->request->isAJAX()) {
			return $this->response->setStatusCode(403)->setJSON([
				'status' => 'error',
				'message' => 'Permintaan tidak valid.',
			]);
		}
		if ($this->karyawan->find($id) === null) {
			return $this->response->setStatusCode(404)->setJSON([
				'status' => 'error',
				'message' => 'Data karyawan tidak ditemukan.',
			]);
		}

		$data = $this->karyawanPostData();
		if ($data === null) {
			return $this->response->setStatusCode(422)->setJSON([
				'status' => 'error',
				'message' => 'Jabatan dan nama karyawan wajib diisi.',
			]);
		}

		if (!$this->karyawan->update($id, $data)) {
			log_message('error', 'Gagal mengubah data karyawan ' . $id . ': ' . json_encode($this->karyawan->errors()));
			return $this->response->setStatusCode(500)->setJSON([
				'status' => 'error',
				'message' => 'Perubahan data karyawan gagal disimpan.',
			]);
		}

		return $this->response->setJSON([
			'status' => 'success',
			'message' => 'Data karyawan berhasil diperbarui.',
		]);
	}

	public function addnewJabatan()
	{
		if (!$this->request->isAJAX()) {
			return $this->response->setStatusCode(403)->setJSON([
				'status' => 'error',
				'message' => 'Permintaan tidak valid.',
			]);
		}

		$data = $this->jabatanPostData();
		if ($data === null) {
			return $this->response->setStatusCode(422)->setJSON([
				'status' => 'error',
				'message' => 'Departemen, nama jabatan, dan gaji wajib diisi dengan benar.',
			]);
		}

		$idJabatan = $this->jabatan->insert($data);
		if ($idJabatan === false) {
			log_message('error', 'Gagal menambahkan data jabatan: ' . json_encode($this->jabatan->errors()));
			return $this->response->setStatusCode(500)->setJSON([
				'status' => 'error',
				'message' => 'Data jabatan gagal disimpan.',
			]);
		}

		return $this->response->setJSON([
			'status' => 'success',
			'message' => 'Data jabatan berhasil ditambahkan.',
			'data' => array_merge(['id_jabatan' => (int) $idJabatan], $data),
		]);
	}

	public function getJabatan(int $id)
	{
		$jabatan = $this->jabatan->find($id);
		if ($jabatan === null) {
			return $this->response->setStatusCode(404)->setJSON([
				'status' => 'error',
				'message' => 'Data jabatan tidak ditemukan.',
			]);
		}

		return $this->response->setJSON([
			'status' => 'success',
			'data' => $jabatan,
		]);
	}

	public function updateJabatan(int $id)
	{
		if (!$this->request->isAJAX()) {
			return $this->response->setStatusCode(403)->setJSON([
				'status' => 'error',
				'message' => 'Permintaan tidak valid.',
			]);
		}
		if ($this->jabatan->find($id) === null) {
			return $this->response->setStatusCode(404)->setJSON([
				'status' => 'error',
				'message' => 'Data jabatan tidak ditemukan.',
			]);
		}

		$data = $this->jabatanPostData();
		if ($data === null) {
			return $this->response->setStatusCode(422)->setJSON([
				'status' => 'error',
				'message' => 'Departemen, nama jabatan, dan gaji wajib diisi dengan benar.',
			]);
		}

		if (!$this->jabatan->update($id, $data)) {
			log_message('error', 'Gagal mengubah data jabatan ' . $id . ': ' . json_encode($this->jabatan->errors()));
			return $this->response->setStatusCode(500)->setJSON([
				'status' => 'error',
				'message' => 'Perubahan data jabatan gagal disimpan.',
			]);
		}

		return $this->response->setJSON([
			'status' => 'success',
			'message' => 'Data jabatan berhasil diperbarui.',
			'data' => array_merge(['id_jabatan' => $id], $data),
		]);
	}

	public function delete_jabatan()
	{
		if (!$this->request->isAJAX()) {
			return $this->response->setStatusCode(403)->setJSON([
				'status' => 'error',
				'message' => 'Permintaan tidak valid.',
			]);
		}

		$id = filter_var($this->request->getPost('id') ?? $this->request->getGet('id'), FILTER_VALIDATE_INT);
		if ($id === false || $id < 1) {
			return $this->response->setStatusCode(422)->setJSON([
				'status' => 'error',
				'message' => 'ID jabatan tidak valid.',
			]);
		}
		if ($this->jabatan->find($id) === null) {
			return $this->response->setStatusCode(404)->setJSON([
				'status' => 'error',
				'message' => 'Data jabatan tidak ditemukan.',
			]);
		}
		if ($this->karyawan->where('id_jabatan', $id)->countAllResults() > 0) {
			return $this->response->setStatusCode(409)->setJSON([
				'status' => 'error',
				'message' => 'Jabatan masih digunakan oleh karyawan dan tidak dapat dihapus.',
			]);
		}
		if (!$this->jabatan->delete($id)) {
			log_message('error', 'Gagal menghapus data jabatan ' . $id);
			return $this->response->setStatusCode(500)->setJSON([
				'status' => 'error',
				'message' => 'Data jabatan gagal dihapus.',
			]);
		}

		return $this->response->setJSON([
			'status' => 'success',
			'message' => 'Data jabatan berhasil dihapus.',
		]);
	}

	public function showdatakaryawan()
	{
		$viewdata = $this->karyawan->table('karyawan')->select('id_karyawan, nik_karyawan, nama_karyawan, email_karyawan, 
		hp_karyawan, bank_rekening_karyawan, nomor_rekening_karyawan, nama_rekening_karyawan, ttl_karyawan, jenkel_karyawan, alamat_karyawan, tglmasuk_karyawan, status_karyawan, departement_jabatan, nama_jabatan')->join('jabatan', 'jabatan.id_jabatan = karyawan.id_jabatan')->orderBy('karyawan.id_jabatan', 'DESC');
		return DataTable::of($viewdata)->add('aksi', function ($row) {
			return '<button class="btn btn-warning btn-sm edit-karyawan" type="button" data-id="' . (int) $row->id_karyawan . '" title="Edit"><i class="ti-pencil-alt"></i></button>';
		})->add('delete', function ($row) {
			return '<button class="btn btn-danger btn-sm delete-karyawan" type="button" data-id="' . (int) $row->id_karyawan . '" title="Hapus"><i class="ti-trash"></i></button>';
		})->toJson(true);
	}

	public function delete_karyawan()
	{
		if (!$this->request->isAJAX()) {
			return $this->response->setStatusCode(403)->setJSON([
				'status' => 'error',
				'message' => 'Permintaan tidak valid.',
			]);
		}

		$id = filter_var($this->request->getPost('id') ?? $this->request->getGet('id'), FILTER_VALIDATE_INT);
		if ($id === false || $id < 1) {
			return $this->response->setStatusCode(422)->setJSON([
				'status' => 'error',
				'message' => 'ID karyawan tidak valid.',
			]);
		}
		$karyawan = $this->karyawan->find($id);
		if ($karyawan === null) {
			return $this->response->setStatusCode(404)->setJSON([
				'status' => 'error',
				'message' => 'Data karyawan tidak ditemukan.',
			]);
		}
		if ($this->gajikaryawan->where('id_karyawan', $id)->countAllResults() > 0) {
			return $this->response->setStatusCode(409)->setJSON([
				'status' => 'error',
				'message' => 'Karyawan memiliki riwayat gaji dan tidak dapat dihapus.',
			]);
		}
		if (!$this->karyawan->delete($id)) {
			log_message('error', 'Gagal menghapus data karyawan ' . $id);
			return $this->response->setStatusCode(500)->setJSON([
				'status' => 'error',
				'message' => 'Data karyawan gagal dihapus.',
			]);
		}

		return $this->response->setJSON([
			'status' => 'success',
			'message' => 'Data karyawan berhasil dihapus.',
		]);
	}

	public function showdatajabatan()
	{
		$viewdata = $this->jabatan->table('jabatan')->select('id_jabatan, departement_jabatan, nama_jabatan, gaji_jabatan');
		return DataTable::of($viewdata)->add('delete', function ($row) {
			return '<button class="btn btn-danger btn-sm delete-jabatan" type="button" data-id="' . (int) $row->id_jabatan . '" title="Hapus"><i class="ti-trash"></i></button>';
		})->add('edit', function ($row) {
			return '<button class="btn btn-warning btn-sm edit-jabatan" type="button" data-id="' . (int) $row->id_jabatan . '" title="Edit"><i class="ti-pencil-alt"></i></button>';
		})->toJson(true);
	}

	private function karyawanPostData(): ?array
	{
		$idJabatan = filter_var($this->request->getPost('kategori-jabatan-karyawan'), FILTER_VALIDATE_INT);
		$nik = trim((string) $this->request->getPost('nik-karyawan'));
		$nama = trim((string) $this->request->getPost('nama-karyawan'));

		if (
			$idJabatan === false
			|| $idJabatan < 1
			|| $this->jabatan->find($idJabatan) === null
			|| $nama === ''
		) {
			return null;
		}

		return [
			'id_jabatan' => $idJabatan,
			'nik_karyawan' => $nik,
			'nama_karyawan' => ucwords($nama),
			'email_karyawan' => $this->request->getPost('email-karyawan'),
			'hp_karyawan' => $this->request->getPost('hp-karyawan'),
			'bank_rekening_karyawan' => $this->request->getPost('bank-rekening-karyawan'),
			'nomor_rekening_karyawan' => $this->request->getPost('nomor-rekening-karyawan'),
			'nama_rekening_karyawan' => $this->request->getPost('nama-rekening-karyawan'),
			'ttl_karyawan' => $this->request->getPost('tl-karyawan'),
			'jenkel_karyawan' => $this->request->getPost('jenkel-karyawan'),
			'alamat_karyawan' => ucwords(trim((string) $this->request->getPost('alamat-karyawan'))),
			'tglmasuk_karyawan' => $this->request->getPost('tanggal-masuk-karyawan'),
			'status_karyawan' => $this->request->getPost('status-karyawan'),
		];
	}

	private function jabatanPostData(): ?array
	{
		$departemen = trim((string) $this->request->getPost('dept-jabatan'));
		$nama = trim((string) $this->request->getPost('nama-jabatan'));
		$gajiValue = $this->request->getPost('gaji-jabatan');

		if (
			$departemen === ''
			|| $nama === ''
			|| !is_numeric($gajiValue)
			|| !is_finite((float) $gajiValue)
			|| (float) $gajiValue < 0
		) {
			return null;
		}

		return [
			'departement_jabatan' => ucwords($departemen),
			'nama_jabatan' => ucwords($nama),
			'gaji_jabatan' => (float) $gajiValue,
		];
	}
	// END CONTROLLER PAGE FINANCE > KARYAWAN===================================
	// CONTROLLER PAGE FINANCE / PENJUALAN===================================
	public function laporan_penjualan()
	{
		$data = [
			'tittle' => 'Laporan Penjualan - VSKomputer'
		];
		return view('/finance/laporan_pj', $data);
	}

	public function view_invoice() //function modal edit penjualan tabel bawah tampil list barang
	{
		if (strtolower(trim((string) session()->get('LEVEL'))) === 'kasir' && $this->request->getVar('invoice')) {
			session()->setFlashdata('warning', 'Anda tidak memiliki akses ke detail invoice.');
			return redirect()->to('/');
		}

		$invoice = $this->request->getVar('invoice');
		$result_listnota = $this->penjualanID->GetListNota($invoice);
		$result_qty = $this->penjualanID->JumlahQTY($invoice);
		$result_hargaawal = $this->penjualanID->JumlahHargaAwal($invoice);
		$result_hargajual = $this->penjualanID->JumlahHargaJual($invoice);

		$result = [
			'listnota' => $result_listnota,
			'qty' => $result_qty,
			'hargaawal' => $result_hargaawal,
			'hargajual' => $result_hargajual,
		];
		return json_encode($result);
	}

	public function edit_invoice() //pertimbangkan perlu diganti short by invoice dari db penjualan (on proses)
	{
		if (strtolower(trim((string) session()->get('LEVEL'))) === 'kasir') {
			session()->setFlashdata('warning', 'Anda tidak memiliki akses ke pengubahan invoice.');
			return redirect()->to('/');
		}

		$invoice = $this->request->getVar('invoice');
		$result = $this->inv_pj->show_edit_inv($invoice);
		return json_encode($result);
	}

	public function saveinfoinvoice()
	{
		if (strtolower(trim((string) session()->get('LEVEL'))) === 'kasir') {
			session()->setFlashdata('warning', 'Anda tidak memiliki akses ke pengubahan invoice.');
			return redirect()->to('/');
		}

		if ($this->request->isAJAX()) {
			$invoice = $this->request->getVar('invoice');
			$tgl_trx = $this->request->getVar('tangal-laporan-edit');
			$oldData = $this->inv_pj->find($invoice);
			if (
				($oldData && is_periode_locked((string) ($oldData['TGL_TRX'] ?? '')))
				|| (is_string($tgl_trx) && is_periode_locked($tgl_trx))
			) {
				$lockedDate = $oldData['TGL_TRX'] ?? $tgl_trx;
				return $this->response->setStatusCode(409)->setJSON(['status' => 'error', 'message' => get_lock_message((string) $lockedDate)]);
			}
			$tgl_tempo = $this->request->getVar('jatuh-tempo-laporan-edit');
			$status_text = 'Pencairan Dana Pending';
			if (!empty($tgl_trx) && !empty($tgl_tempo)) {
				$date_trx = new \DateTime($tgl_trx);
				$date_tempo = new \DateTime($tgl_tempo);

				// Menghilangkan komponen jam/menit/detik agar murni membandingkan tanggalnya saja
				$date_trx->setTime(0, 0, 0);
				$date_tempo->setTime(0, 0, 0);

				if ($date_trx < $date_tempo) {
					$status_text = 'Pending';
				} elseif ($date_trx > $date_tempo) {
					$status_text = 'Terlambat';
				} else {
					$status_text = 'Selesai';
				}
			}
			// var_dump($invoice);
			$data = [
				'TGL_TRX' => $this->request->getVar('tangal-laporan-edit'),
				'GRAND_TOTAL' => $this->request->getVar('gtotal-laporan-edit'),
				'BARANG' => $this->request->getVar('customer-laporan-edit'),
				'inv_ol' => $this->request->getVar('keterangan-laporan-edit'),
				'ongkir' => $this->request->getVar('biayamin-laporan-edit'),
				'laba_ongkir' => $this->request->getVar('biayaplus-laporan-edit'),
				'potongan' => $this->request->getVar('biayaadm-laporan-edit'),
				'modal' => $this->request->getVar('modal-laporan-edit'),
				'laba_bersih' => $this->request->getVar('gtotal-laporan-edit') - $this->request->getVar('modal-laporan-edit') - $this->request->getVar('biayamin-laporan-edit') + $this->request->getVar('biayaplus-laporan-edit') - $this->request->getVar('biayaadm-laporan-edit'),
				'INV_JATUH_TEMPO' => $this->request->getVar('jatuh-tempo-laporan-edit'),
				'INV_STATUS' => $status_text
			];
			// var_dump($data);
			if ($this->inv_pj->update($invoice, $data)) {
				log_aktivitas('penjualan', 'UPDATE', is_scalar($invoice) ? (string) $invoice : null, 'Mengubah data invoice penjualan', $oldData, $data);
			}
			return $this->response->setJSON(['success' => true]);
		}
	}

	public function viewdata_invoice_penjualan()
	{
		$request = \Config\Services::request();
		$isSuper = strtolower(trim((string) session()->get('LEVEL'))) === 'super';

		$columns = $isSuper
			? 'id_inv, TGL_TRX, BARANG, inv_ol, GRAND_TOTAL, ongkir, laba_ongkir, potongan, modal, laba_bersih, INV_JATUH_TEMPO, INV_STATUS'
			: 'id_inv, TGL_TRX, BARANG, inv_ol, GRAND_TOTAL, INV_JATUH_TEMPO';
		$viewdata = $this->inv_pj->select($columns)->orderBy('TGL_TRX', 'DESC');
		$table = DataTable::of($viewdata)->filter(function ($builder) use ($request) {
			$startDate = $request->getGet('pj_start_date');
			$endDate = $request->getGet('pj_end_date');

			if (!empty($startDate) && !empty($endDate)) {
				$builder->where('TGL_TRX >=', $startDate)
					->where('TGL_TRX <=', $endDate);
			}
		});

		if (!$isSuper) {
			return $table->add('action', function ($row) {
				return '<a href="/transaksi/penjualan/print/' . $row->id_inv . '" target="_blank" class="btn btn-success btn-sm ti-printer"></a>';
			})->toJson(true);
		}

		return $table->add('view', function ($row) {
			return '<a href="/finance/view_invoice?invoice=' . $row->id_inv . '" class="view-invoice"><button class="btn btn-primary btn-sm ti-list " type="button" onclick="view_inv()"></button></a>';
		})->add('action', function ($row) {
			return '<a href="/finance/edit_invoice?invoice=' . $row->id_inv . '" class="edit-invoice"><button class="btn btn-primary btn-sm ti-pencil-alt " type="button" onclick="edit_invoice()"></button></a>';
		})->add('print', function ($row) {
			return '<a href="/transaksi/penjualan/print/' . $row->id_inv . '" target="_blank" class="btn btn-success btn-sm ti-printer"></a>';
		})->add('delete', function ($row) {
			return '<a href="/laporan/penjualan/delete-invoice/' . $row->id_inv . '" class="" ><button class="btn btn-danger btn-sm ti-trash" type="button" onclick="return confirm(\'Yakin hapus data?\')"></button></a>';
		})->toJson(true);
	}

	public function viewdata_masterbarang_edit_laporan_penjualan()
	{
		$viewdata = $this->masterbarang->table('master_barang')->select('master_barang.ID_BARANG, NAMA_BARANG, STOK, master_barang.SATUAN')->join('kategori', 'kategori.ID_KATEGORI = master_barang.ID_KATEGORI')->where('NOT ' . barang_aset_murni_condition('master_barang'), null, false)->orderBy('master_barang.ID_BARANG', 'DESC');
		return DataTable::of($viewdata)->add('add', function ($row) {
			return '<a href="/transaksi/addbarang?id=' . $row->ID_BARANG . '" class="add-listbarang-laporan-pj"><button class="btn btn-primary btn-sm fa fa-plus" type="button" onclick="addbrgfromlist_edit_laporan_pj()"></button></a>';
		})->toJson(true);
	}

	public function deleteInvoicePenjualan(mixed $id)
	{
		if (strtolower(trim((string) session()->get('LEVEL'))) === 'kasir') {
			session()->setFlashdata('warning', 'Anda tidak memiliki akses untuk menghapus invoice.');
			return redirect()->to('/');
		}

		$oldData = $this->inv_pj->find($id);
		if ($oldData && is_periode_locked((string) ($oldData['TGL_TRX'] ?? ''))) {
			return redirect()->to('/laporan/penjualan')->with('error', get_lock_message((string) $oldData['TGL_TRX']));
		}
		$this->inv_pj->delete($id);
		$this->penjualanID->where('INV_PENJUALAN', $id)->delete();
		$this->garansi->where('INV_PENJUALAN', $id)->delete();
		if ($oldData) {
			log_aktivitas('penjualan', 'DELETE', (string) $id, 'Menghapus invoice penjualan', $oldData, null);
		}
		return redirect()->to('/laporan/penjualan');
		// $id = $this->request->getVar('id');
		// $hapus = $this->pembelian->deletebuy($id);
		// if ($hapus) {
		// 	return redirect()->to('transaksi/pembelian');
		// }
	}
	// END CONTROLLER PAGE FINANCE / PENJUALAN===================================

	// CONTROLLER PAGE BUKU KAS===================================
	public function buku_kas()
	{
		$data = [
			'tittle' => 'Buku Kas - VSKomputer'
		];
		return view('/finance/buku_kas', $data);
	}

	public function save_buku_kas()
	{
		$saldo = 0;
		$jenis_transaksi = $this->request->getVar('jenis-transaksi-buku-kas');
		$pemasukan = ($jenis_transaksi == 'pemasukan') ? $this->request->getVar('pemasukan-buku-kas') : 0;
		$pengeluaran = ($jenis_transaksi == 'pengeluaran') ? $this->request->getVar('pengeluaran-buku-kas') : 0;

		if ($this->request->isAJAX()) {
			$tanggal = $this->request->getVar('tgl-buku-kas');
			if (is_string($tanggal) && is_periode_locked($tanggal)) {
				return $this->response->setStatusCode(409)->setJSON(['status' => 'error', 'message' => get_lock_message($tanggal)]);
			}
			$data = [
				'ID_LOGIN' => $this->request->getVar('id-login-buku-kas'),
				'TANGGAL_KAS' => $this->request->getVar('tgl-buku-kas'),
				'RINCIAN_KAS' => ucwords($this->request->getVar('rincian-buku-kas')),
				'KATEGORI_KAS' => ucwords($this->request->getVar('kategori-buku-kas')),
				'PEMASUKAN_KAS' => $pemasukan,
				'PENGELUARAN_KAS' => $pengeluaran,
			];
			if ($this->bukukas->insert($data)) {
				log_aktivitas('buku_kas', 'CREATE', null, 'Menambahkan transaksi buku kas', null, $data);
			}
			return json_encode(['status' => 'success', 'message' => 'Data Buku Kas Berhasil Ditambahkan']);
		}
	}

	public function viewdata_buku_kas()
	{
		$request = \Config\Services::request();
		$builder = $this->bukukas->builder();

		$builder->select("ID_KAS, TANGGAL_KAS, RINCIAN_KAS, KATEGORI_KAS, PEMASUKAN_KAS, PENGELUARAN_KAS, '' AS SALDO");

		return DataTable::of($builder)
			->filter(function ($builder) use ($request) {
				$startDate = $request->getPost('start_date');
				$endDate = $request->getPost('end_date');

				if (!empty($startDate)) {
					$builder->where('TANGGAL_KAS >=', $startDate);
				}
				if (!empty($endDate)) {
					$builder->where('TANGGAL_KAS <=', $endDate);
				}
			})
			->addNumbering('no')
			->edit('SALDO', function ($row) {
				// Hitung nilai saldo berjalan dinamis per baris data
				$db = \Config\Database::connect();
				$query = $db->query("SELECT SUM(b.PEMASUKAN_KAS - b.PENGELUARAN_KAS) AS total FROM buku_kas b WHERE b.ID_KAS <= ?", [$row->ID_KAS]);
				$result = $query->getRow();

				return (float) ($result->total ?? 0);
			})
			->toJson(true);
	}

	// public function viewdata_buku_kas()
	// {

	// 	$viewdata = $this->bukukas->select('ID_KAS, TANGGAL_KAS, RINCIAN_KAS, KATEGORI_KAS, PEMASUKAN_KAS, PENGELUARAN_KAS, 
	// 	(SELECT SUM(b.PEMASUKAN_KAS - b.PENGELUARAN_KAS) FROM buku_kas b WHERE b.ID_KAS <= buku_kas.ID_KAS) AS SALDO', false);

	// 	$search = $this->request->getPost('search');
	// 	$dataTable =  DataTable::of($viewdata)
	// 		->format('PEMASUKAN_KAS', function ($value) {
	// 			return number_format($value, 0, ',', '.');
	// 		})->format('PENGELUARAN_KAS', function ($value) {
	// 			return number_format($value, 0, ',', '.');
	// 		})->format('SALDO', function ($value) {
	// 			$nilai = $value ? $value : 0;
	// 			return number_format($nilai, 0, ',', '.');
	// 		});

	// 	if (isset($search['value']) && $search['value'] !== "") {
	// 		$dataTable->postQuery(function ($builder) {
	// 			// Mengosongkan batasan LIMIT yang otomatis dibuat oleh library
	// 			$builder->limit(null, null);
	// 		});
	// 	}
	// 	return $dataTable->toJson(true);
	// }
	// End CONTROLLER PAGE BUKU KAS===================================

	// CONTROLLER PAGE LAPORAN PEMBELIAN===================================
	public function laporanbl()
	{
		$data = [
			'tittle' => 'Laporan Pembelian - VSKomputer'
		];
		return view('/finance/laporan_bl', $data);
	}

	public function ringkasanPembelian()
	{
		$startDate = $this->request->getGet('start_date');
		$endDate = $this->request->getGet('end_date');
		$jenisPembelian = $this->request->getGet('jenis_pembelian');

		return $this->response->setJSON(
			$this->pembelian->ringkasanPembayaran($startDate, $endDate, $jenisPembelian)
		);
	}

	public function showpembelianAll()
	{
		// 1. Ambil instance request aktif dari CodeIgniter 4
		$request = \Config\Services::request();

		$viewdata = $this->pembelian->table('pembelian_barang')->select('ID_BELI, NAMA_BARANG, supplier.NAMA, NamaSUPP, JUMLAH, pembelian_barang.SATUAN, HARGA_BELI, TGL_GARANSI, TGL_BELI, BUY_PAYMENT, BUY_TGL_TEMPO, BUY_TGL_PELUNASAN')
			->join('master_barang', 'master_barang.ID_BARANG = pembelian_barang.ID_BARANG')
			->join('supplier', 'supplier.ID_SUPP = pembelian_barang.ID_SUPP')->orderBy('TGL_BELI', 'DESC');

		return DataTable::of($viewdata)->filter(function ($builder) use ($request) {
			$startDate = $request->getGet('start_date');
			$endDate = $request->getGet('end_date');
			$paymentStatus = $request->getGet('payment_status');
			$jenisPembelian = $request->getGet('jenis_pembelian');

			if (!empty($startDate) && !empty($endDate)) {
				$builder->where('TGL_BELI >=', $startDate)
					->where('TGL_BELI <=', $endDate);
			}

			if ($jenisPembelian === 'dagang') {
				$builder->where('COALESCE(pembelian_barang.ID_GUDANG_TUJUAN,1)', 1);
			} elseif ($jenisPembelian === 'inventaris') {
				$builder->where('pembelian_barang.ID_GUDANG_TUJUAN', 3);
			}

			if (in_array($paymentStatus, ['belum_lunas', 'overdue'], true)) {
				$unpaidCondition = "LOWER(TRIM(COALESCE(BUY_PAYMENT, ''))) = 'tempo'";
				$unpaidDatesCondition = "COALESCE(BUY_TGL_PELUNASAN, '0000-00-00') IN ('', '0000-00-00')";

				$builder->where($unpaidCondition, null, false)
					->where($unpaidDatesCondition, null, false);

				if ($paymentStatus === 'overdue') {
					$builder->where("BUY_TGL_TEMPO IS NOT NULL AND BUY_TGL_TEMPO NOT IN ('', '0000-00-00')", null, false)
						->where('BUY_TGL_TEMPO <', date('Y-m-d'));
				} else {
					$builder->groupStart()
						->where('BUY_TGL_TEMPO IS NULL', null, false)
						->orWhere('BUY_TGL_TEMPO', '')
						->orWhere('BUY_TGL_TEMPO', '0000-00-00')
						->orWhere('BUY_TGL_TEMPO >=', date('Y-m-d'))
						->groupEnd();
				}
			}
		})->add('delete', function ($row) {
			return '<a href="/Transaksi/deletePembelian?id=' . $row->ID_BELI . '" class="delete-buy"><button class="btn btn-danger btn-sm mdi mdi-delete" type="button" onclick="deletePembelian()"></button></a>';
		})->add('edit', function ($row) {
			return '<a href="/Finance/viewPembelian?id=' . $row->ID_BELI . '" class="edit-buy"><button class="btn btn-warning btn-sm mdi mdi-pencil" type="button" onclick="editPembelian()"></button></a>';
		})->toJson(true);
	}

	public function viewPembelian()
	{
		if ($this->request->isAJAX()) {
			$idpembelian = $this->request->getVar('id');
			$result = $this->pembelian->showpembelianbyID($idpembelian);
			return json_encode($result);
		}
	}

	public function saveeditpembelian()
	{
		if ($this->request->isAJAX()) {
			$idpembelian = $this->request->getVar('input-id-pembelian');
			$oldData = $this->pembelian->find($idpembelian);
			if ($oldData && is_periode_locked((string) ($oldData['TGL_BELI'] ?? ''))) {
				return $this->response->setStatusCode(409)->setJSON(['status' => 'error', 'message' => get_lock_message((string) $oldData['TGL_BELI'])]);
			}
			$data = [
				// 'ID_BELI' => $this->request->getVar('input-id-pembelian'),
				'BUY_PAYMENT' => $this->request->getVar('buy-payment'),
				'BUY_TGL_TEMPO' => $this->request->getVar('tgl-tempo-edit'),
				'BUY_TGL_PELUNASAN' => $this->request->getVar('tgl-pelunasan-edit')
			];
			if ($this->pembelian->update($idpembelian, $data)) {
				log_aktivitas('pembelian', 'UPDATE', is_scalar($idpembelian) ? (string) $idpembelian : null, 'Mengubah pembayaran transaksi pembelian', $oldData, $data);
			}
			$result = ['status' => 'success'];
			return json_encode($result);
		}
	}
	// END CONTROLLER PAGE LAPORAN PEMBELIAN===================================

	public function laba()
	{
		$labaPaid = $this->inv_pj->JumlahLababyMonthSelesai()[0]['laba_bersih'];
		$totalBeban = $this->bukukas->bebanOperasonal()[0]['PENGELUARAN_KAS'] + $this->bukukas->bebanGaji()[0]['PENGELUARAN_KAS'] + $this->bukukas->bebanPerlengkapan()[0]['PENGELUARAN_KAS'] + $this->bukukas->bebanUtilitas()[0]['PENGELUARAN_KAS'];
		$hasilSebelumPajak = $labaPaid - $totalBeban;
		$data = [
			'tittle' => 'Laba Penjualan - VSKomputer',
			'LabaPaid' => $this->inv_pj->JumlahLababyMonthSelesai(),
			'LabaPending' => $this->inv_pj->JumlahLababyMonthPending(),
			'JumlahLabaBulanIni' => $this->inv_pj->JumlahLababyMonth(),
			'BebanOperasional' => $this->bukukas->bebanOperasonal(),
			'BebanGaji' => $this->bukukas->bebanGaji(),
			'BebanPerlengkapan' => $this->bukukas->bebanPerlengkapan(),
			'BebanUtilitas' => $this->bukukas->bebanUtilitas(),
			'TotalBeban' => $totalBeban,
			'HasilSebelumPajak' => $hasilSebelumPajak,
			'PajakPaymentCash' => $this->inv_pj->PajakPaymentCash(),
			'showBebanOperasional' => $this->bukukas->showBebanOperasional(),
			'showBebanGaji' => $this->bukukas->showBebanGaji(),
			'showBebanPerlengkapan' => $this->bukukas->showBebanPerlengkapan(),
			'showBebanUtilitas' => $this->bukukas->showBebanUtilitas(),
			'TotalLabaCASH' => $this->inv_pj->TotalLabaCASH(),
			'TotalLabaTokopedia' => $this->inv_pj->TotalLabaTokopedia(),
			'TotalLabaShopee' => $this->inv_pj->TotalLabaShopee(),
			'TotalLabaCashPaid' => $this->inv_pj->TotalLabaCashPaid(),
			'TotalLabaTokopediaPaid' => $this->inv_pj->TotalLabaTokopediaPaid(),
			'TotalLabaShopeePaid' => $this->inv_pj->TotalLabaShopeePaid(),
			'TotalLabaCashPending' => $this->inv_pj->TotalLabaCashPending(),
			'TotalLabaTokopediaPending' => $this->inv_pj->TotalLabaTokopediaPending(),
			'TotalLabaShopeePending' => $this->inv_pj->TotalLabaShopeePending()
		];
		return view('/finance/laba', $data);
	}
}
