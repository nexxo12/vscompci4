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
use App\Models\Service;
use App\Models\SuratJalan;
use CodeIgniter\Exceptions\AlertError;
use \Hermawan\DataTables\DataTable;
use PhpParser\Node\Stmt\Echo_;

class Transaksi extends BaseController
{

	protected Pembelian $pembelian;
	protected Masterbarang $masterbarang;
	protected Supplier $supplier;
	protected InvPenjualan $inv_pj;
	protected Customer $customer;
	protected Listpenjualan $list_pj;
	protected PenjualanModel $penjualanID;
	protected Garansi $garansi;
	protected Service $service;
	protected SuratJalan $suratjalan;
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
		$this->service = new Service();
		$this->suratjalan = new SuratJalan();
	}

	// CONTROLLER PAGE PEMBELIAN===================================
	public function pembelian()
	{
		$data = [
			'tittle' => 'Pembelian - VSKomputer',
			'supplier' => $this->supplier->ShowSupplier(),
			'showpembelian' => $this->pembelian->showpembelian()
		];
		return view('/transaksi/pembelian', $data);
	}
	public function deletePembelian()
	{
		if (strtolower(trim((string) session()->get('LEVEL'))) !== 'super') {
			return $this->response->setStatusCode(403)->setJSON([
				'status' => 'error',
				'message' => 'Anda tidak memiliki akses untuk menghapus pembelian.',
			]);
		}

		if ($this->request->isAJAX()) {
			$idpembelian = $this->request->getVar('id');
			$this->pembelian->delete($idpembelian);
			$result = ['status' => 'success', 'message' => 'Data Pembelian Berhasil Dihapus'];
			return json_encode($result);
		}
	}


	public function refreshid_Pembelian()
	{
		if ($this->request->isAJAX()) {
			$result = $this->pembelian->AutoNumID();
			return json_encode($result);
		}
	}

	public function getBarangPembelian()
	{
		if ($this->request->isAJAX()) {
			$result = $this->masterbarang->ShowBarang();
			return json_encode($result);
		}
	}

	public function showpembelianMonth()
	{
		$viewdata = $this->pembelian->table('pembelian_barang')->select('ID_BELI, NAMA_BARANG, supplier.NAMA, NamaSUPP, JUMLAH, pembelian_barang.SATUAN, HARGA_BELI, TGL_GARANSI, TGL_BELI, BUY_PAYMENT')
			->join('master_barang', 'master_barang.ID_BARANG = pembelian_barang.ID_BARANG')
			->join('supplier', 'supplier.ID_SUPP = pembelian_barang.ID_SUPP')->where('month(TGL_BELI)', date('m'))->where('year(TGL_BELI)', date('Y'))
			->orderBy('TGL_BELI', 'DESC');
		if (strtolower(trim((string) session()->get('LEVEL'))) !== 'super') {
			return DataTable::of($viewdata)->toJson(true);
		}

		return DataTable::of($viewdata)->add('delete', function ($row) {
			return '<a href="/Transaksi/deletePembelian?id=' . $row->ID_BELI . '" class="delete-buy"><button class="btn btn-danger btn-sm mdi mdi-delete" type="button" onclick="deletePembelian()"></button></a>';
		})->toJson(true);
	}

	public function showpembelianAll()
	{
		$viewdata = $this->pembelian->table('pembelian_barang')->select('ID_BELI, NAMA_BARANG, supplier.NAMA, NamaSUPP, JUMLAH, pembelian_barang.SATUAN, HARGA_BELI, TGL_GARANSI, TGL_BELI, BUY_PAYMENT')
			->join('master_barang', 'master_barang.ID_BARANG = pembelian_barang.ID_BARANG')
			->join('supplier', 'supplier.ID_SUPP = pembelian_barang.ID_SUPP')->orderBy('TGL_BELI', 'DESC');
		if (strtolower(trim((string) session()->get('LEVEL'))) !== 'super') {
			return DataTable::of($viewdata)->toJson(true);
		}

		return DataTable::of($viewdata)->add('delete', function ($row) {
			return '<a href="/Transaksi/deletePembelian?id=' . $row->ID_BELI . '" class="delete-buy"><button class="btn btn-danger btn-sm mdi mdi-delete" type="button" onclick="deletePembelian()"></button></a>';
		})->toJson(true);
	}

	public function getSupplierPembelian()
	{
		if ($this->request->isAJAX()) {
			$result = $this->supplier->ShowSupplier();
			return json_encode($result);
		}
	}

	public function savePembelian()
	{
		if (!$this->request->isAJAX()) {
			return $this->response->setStatusCode(403)->setJSON([
				'status' => 'error',
				'message' => 'Akses ditolak.'
			]);
		}

		$idPembelian = $this->request->getVar('id_pembelian');
		$idBarang = $this->request->getVar('idbarang');
		$jumlahValue = $this->request->getVar('jumlah');
		$hargaValue = $this->request->getVar('hargabeli');
		$jumlah = is_scalar($jumlahValue)
			? filter_var($jumlahValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
			: false;
		$hargaBeli = is_scalar($hargaValue) && is_numeric($hargaValue) ? (float) $hargaValue : false;

		if (
			!is_string($idPembelian) || trim($idPembelian) === ''
			|| !is_string($idBarang) || trim($idBarang) === ''
			|| $jumlah === false
			|| $hargaBeli === false
			|| !is_finite($hargaBeli)
			|| $hargaBeli < 0
		) {
			return $this->response->setStatusCode(422)->setJSON([
				'status' => 'error',
				'message' => 'Kode pembelian, barang, jumlah, dan harga beli harus diisi dengan benar.'
			]);
		}

		$idBarang = trim($idBarang);
		$db = \Config\Database::connect();
		if (!$db->transBegin()) {
			return $this->response->setStatusCode(500)->setJSON([
				'status' => 'error',
				'message' => 'Transaksi pembelian tidak dapat dimulai.'
			]);
		}

		try {
			$masterBarang = $db->query(
				'SELECT STOK, HARGA_BELI_MASTER FROM master_barang WHERE ID_BARANG = ? FOR UPDATE',
				[$idBarang]
			)->getRowArray();

			if (!$masterBarang) {
				$db->transRollback();
				return $this->response->setStatusCode(404)->setJSON([
					'status' => 'error',
					'message' => 'Barang tidak ditemukan pada master barang.'
				]);
			}

			$stokLama = (int) ($masterBarang['STOK'] ?? 0);
			if ($stokLama < 0) {
				$db->transRollback();
				return $this->response->setStatusCode(409)->setJSON([
					'status' => 'error',
					'message' => 'Stok master barang tidak valid; pembelian tidak disimpan.'
				]);
			}

			if ($masterBarang['STOK'] === null && !$db->table('master_barang')
				->where('ID_BARANG', $idBarang)
				->update(['STOK' => 0])) {
				throw new \RuntimeException('Gagal menginisialisasi stok master barang.');
			}

			$hargaLama = $masterBarang['HARGA_BELI_MASTER'];
			$hargaBeliMaster = $stokLama > 0 && $hargaLama !== null && is_numeric($hargaLama)
				? round(
					(((float) $hargaLama * (int) $stokLama) + ((float) $hargaBeli * (int) $jumlah)) / ((int) $stokLama + (int) $jumlah),
					0,
					PHP_ROUND_HALF_UP
				)
				: $hargaBeli;
			$stokBaru = (int) $stokLama + (int) $jumlah;

			$inserted = $this->pembelian->insert([
				'ID_BELI' => trim($idPembelian),
				'ID_SUPP' => $this->request->getVar('id_supp'),
				'ID_BARANG' => $idBarang,
				'ID_LOGIN' => $this->request->getVar('idlogin'),
				'JUMLAH' => $jumlah,
				'NamaSUPP' => $this->request->getVar('nama_supp'),
				'SATUAN' => $this->request->getVar('satuan'),
				'HARGA_BELI' => $hargaBeli,
				'TGL_GARANSI' => $this->request->getVar('garansi_buy'),
				'TGL_BELI' => $this->request->getVar('tanggal_input'),
				'BUY_PAYMENT' => $this->request->getVar('buy-payment'),
				'BUY_TGL_TEMPO' => $this->request->getVar('pembelian-jatuh-tempo')
			]);

			if ($inserted === false || $db->transStatus() === false) {
				throw new \RuntimeException('Gagal menyimpan transaksi pembelian.');
			}

			if (!$db->table('master_barang')->where('ID_BARANG', $idBarang)->update([
				'STOK' => (int) $stokBaru,
				'HARGA_BELI_MASTER' => (float) $hargaBeliMaster,
				'G_TOTAL' => (float) ((float) $hargaBeliMaster * (int) $stokBaru)
			]) || $db->transStatus() === false) {
				throw new \RuntimeException('Gagal memperbarui harga beli master barang.');
			}

			$db->query(
				'INSERT INTO stok_gudang (ID_BARANG, ID_GUDANG, STOK) VALUES (?, 1, ?) ' .
				'ON DUPLICATE KEY UPDATE STOK = VALUES(STOK)',
				[$idBarang, (int) $stokBaru]
			);
			if ($db->transStatus() === false) {
				throw new \RuntimeException('Gagal menyinkronkan stok gudang utama.');
			}

			if (!$db->table('kartu_stok')->insert([
				'ID_BARANG' => $idBarang,
				'ID_GUDANG' => 1,
				'JENIS_MUTASI' => 'PEMBELIAN',
				'REF_NO' => trim($idPembelian),
				'STOK_AWAL' => (int) $stokLama,
				'QTY_MASUK' => (int) $jumlah,
				'QTY_KELUAR' => 0,
				'STOK_AKHIR' => (int) $stokBaru,
				'HARGA_MODAL' => (float) $hargaBeli,
				'KETERANGAN' => 'Pembelian barang',
				'ID_LOGIN' => is_scalar(session('ID_LOGIN')) ? (int) session('ID_LOGIN') : null,
			]) || $db->transStatus() === false) {
				throw new \RuntimeException('Gagal mencatat pembelian ke kartu stok.');
			}

			if (!$db->transCommit()) {
				throw new \RuntimeException('Gagal mengonfirmasi transaksi pembelian.');
			}

			return $this->response->setJSON([
				'status' => 'success',
				'message' => 'Data Pembelian Berhasil Ditambahkan'
			]);
		} catch (\Throwable $e) {
			$db->transRollback();
			log_message('error', 'Gagal menyimpan pembelian atau memperbarui harga master: {message}', [
				'message' => $e->getMessage()
			]);

			return $this->response->setStatusCode(500)->setJSON([
				'status' => 'error',
				'message' => 'Pembelian gagal disimpan atau harga master barang gagal diperbarui.'
			]);
		}
	}
	//  END CONTROLLER PEMBELIAN======================================

	// CONTROLLER PAGE PENJUALAN===================================
	public function penjualan()
	{
		$data = [
			'tittle' => 'Penjualan - VSKomputer',
			'autonumPJ' => $this->inv_pj->invoicepj(),
			'showbarang' => $this->masterbarang->ShowBarang(),
			'showcustomer' => $this->customer->showcustomer()
		];
		return view('/transaksi/penjualan', $data);
	}

	public function showstok()
	{
		$viewdata = $this->masterbarang->table('master_barang')->select('master_barang.ID_BARANG, NAMA_BARANG, STOK, master_barang.SATUAN, HARGA_BELI_MASTER')->join('kategori', 'kategori.ID_KATEGORI = master_barang.ID_KATEGORI')->orderBy('master_barang.ID_BARANG', 'DESC');
		return DataTable::of($viewdata)->add('add', function ($row) {
			return '<a href="/transaksi/addbarang?id=' . $row->ID_BARANG . '" class="addbrg-fromlist"><button class="btn btn-primary btn-sm fa fa-plus" type="button" onclick="addbrgfromlist()"></button></a>';
		})->toJson(true);
	}

	public function addbarang()
	{
		$idbarang = $this->request->getVar('id');
		$result = $this->masterbarang->showbarangbyid($idbarang);
		return json_encode($result);
	}


	public function printnota($inv) //FUNCTICON DI ROUTE
	{
		// $invnota = $this->request->getVar('inv');
		$nota_inv = $this->penjualanID->GetListNota($inv);
		$sum_qty = $this->penjualanID->JumlahQTY($inv);
		$sum_subtotal = $this->penjualanID->JumlahSubtotal($inv);
		$sum_totalharga = $this->penjualanID->JumlahTotalHarga($inv);
		$sum_dp = $this->penjualanID->JumlahDP($inv);
		$sum_diskon = $this->penjualanID->JumlahDiskon($inv);
		$sum_nett = $this->penjualanID->JumlahNett($inv);
		$data = [
			'tittle' => 'Print Nota ' . $inv,
			'viewnota' => $nota_inv,
			'sum_qty' => $sum_qty,
			'sum_subtotal' => $sum_subtotal,
			'sum_totalharga' => $sum_totalharga,
			'sum_dp' => $sum_dp,
			'sum_diskon' => $sum_diskon,
			'sum_nett' => $sum_nett

		];
		// var_dump($data['viewnota']);
		return view('/transaksi/print', $data);
	}

	public function showlistbarang()
	{
		if ($this->request->isAJAX()) {
			$result = $this->list_pj->showlistpenjualan();
			return json_encode($result);
			// $db = \Config\Database::connect();
			// $builder = $db->table('list_penjualan')->select('ID_BARANG, HARGA_JL, JUMLAH_BELI, TOTAL_HARGA');
			// return DataTable::of($builder)->addNumbering()->toJson();
		}
	}
	public function refreshidpj()
	{
		if ($this->request->isAJAX()) {
			$result = $this->penjualanID->AutonumIDPJ();
			return json_encode($result);
		}
	}

	public function TotalHarga()
	{
		if ($this->request->isAJAX()) {
			$id = $this->request->getVar('id');
			$result = $this->list_pj->TotalPJ($id);
			return json_encode($result);
		}
	}

	public function Subtotal()
	{
		if ($this->request->isAJAX()) {
			$id = $this->request->getVar('id');
			$result = $this->list_pj->Subtotal($id);
			return json_encode($result);
		}
	}

	public function GetCatatan()
	{
		if ($this->request->isAJAX()) {
			$id = $this->request->getVar('id');
			$result = $this->list_pj->GetCatatan($id);
			return json_encode($result);
		}
	}

	public function GetSumModal()
	{
		if ($this->request->isAJAX()) {
			$id = $this->request->getVar('id');
			$result = $this->penjualanID->JumlahHargaAwal($id);
			return json_encode($result);
		}
	}

	public function GetDP()
	{
		if ($this->request->isAJAX()) {
			$id = $this->request->getVar('id');
			$result = $this->list_pj->GetDP($id);
			return json_encode($result);
		}
	}

	public function GetDiskon()
	{
		if ($this->request->isAJAX()) {
			$id = $this->request->getVar('id');
			$result = $this->list_pj->GetDiskon($id);
			return json_encode($result);
		}
	}

	public function InserttoinvPJ()
	{
		if ($this->request->isAJAX()) {
			$this->inv_pj->insert([
				'id_inv' => $this->request->getVar('id'),
				'TGL_TRX' => $this->request->getVar('tanggal'),
				'BARANG' => $this->request->getVar('typecustomer'),
				'GRAND_TOTAL' => $this->request->getVar('grandtotal'),
				'inv_ol' => $this->request->getVar('keterangan'),
				'modal' => $this->request->getVar('summodal'),
				'INV_JATUH_TEMPO' => $this->request->getVar('jatem')
			]);
		}
		return json_encode(['status' => 'success']);
	}

	public function GetNamaCustomer()
	{
		if ($this->request->isAJAX()) {
			$id = $this->request->getVar('id');
			$result = $this->list_pj->GetNamaCustomer($id);
			return json_encode($result);
		}
	}


	public function addcart()
	{
		if ($this->request->isAJAX()) {
			$this->list_pj->insert([
				'ID_PENJUALAN' => $this->request->getVar('idpenjualan'),
				'INV_PENJUALAN' => $this->request->getVar('invoice'),
				'ID_BARANG' => $this->request->getVar('idbarang'),
				'ID_PELANGGAN' => $this->request->getVar('typecustomer'),
				'ID_LOGIN' => $this->request->getVar('idkasir'),
				'TANGGAL_TRANSAKSI' => $this->request->getVar('tanggal'),
				'NAMACUST' => $this->request->getVar('namacustomer'),
				'ALAMAT' => $this->request->getVar('alamat'),
				'REFMP' => $this->request->getVar('refinv_mp'),
				'CATATAN' => $this->request->getVar('catatan'),
				'JUMLAH_BELI' => $this->request->getVar('qty'),
				'HARGA_AWAL' => $this->request->getVar('modalbarang'),
				'HARGA_JL' => $this->request->getVar('harga'),
				'DP' => $this->request->getVar('input-dp'),
				'DISKON' => $this->request->getVar('input-diskon'),
				'SUBTOTAL' => $this->request->getVar('harga') * $this->request->getVar('qty'),
				'TOTAL_HARGA' => $this->request->getVar('harga') * $this->request->getVar('qty') - $this->request->getVar('input-diskon'),
				'TOTAL_NETT' => $this->request->getVar('harga') * $this->request->getVar('qty') - $this->request->getVar('input-dp') - $this->request->getVar('input-diskon'),
				'LABA' => $this->request->getVar('harga') * $this->request->getVar('qty') - $this->request->getVar('input-diskon') - $this->request->getVar('modalbarang') * $this->request->getVar('qty')

			]);
			// return redirect()->to('index');
		}
	}

	public function ClearListPenjualan()
	{
		if ($this->request->isAJAX()) {
			$result = $this->list_pj->ClearListPenjualan();
			return json_encode($result);
		}
	}

	public function deletecart()
	{
		$id = $this->request->getVar('id');
		$result = $this->list_pj->deletelist($id);
		return json_encode($result);
	}

	public function delete_barang()
	{
		$id = $this->request->getVar('id');
		$result = [
			'delete' => $this->penjualanID->deletelist($id),
			'delete_garansi' => $this->garansi->delete_garansi($id),
			'delete_list' => $this->list_pj->deletelist($id)
		];
		return json_encode($result);
	}
	//  END CONTROLLER PENJUALAN======================================


	//CONTROLLER LIVE ORDER========================================
	public function liveOrder()
	{
		$data = [
			'title' => 'Live Order - VSKomputer'
		];
		return view('/transaksi/order', $data);
	}

	public function viewdata_order()
	{
		$request = \Config\Services::request();
		$tanggal = $request->getGet('tanggal') ?: date('Y-m-d');

		$viewdata = $this->inv_pj
			->select('id_inv, TGL_TRX, BARANG, GRAND_TOTAL, inv_ol')
			->orderBy("CAST(SUBSTRING_INDEX(id_inv, '-', -1) AS UNSIGNED)", 'DESC', false);

		return DataTable::of($viewdata)
			->filter(function ($builder) use ($tanggal) {
				$builder->where('DATE(TGL_TRX)', $tanggal);
			})->add('print', function ($row) {
				return '<a href="/transaksi/penjualan/print/' . $row->id_inv . '" target="_blank" class="btn btn-success btn-sm btn-print-order" data-id="' . $row->id_inv . '"><i class="fa fa-print"></i></a>';
			})
			->toJson(true);
	}

	public function cek_order_terbaru()
	{
		$tanggal = $this->request->getGet('tanggal') ?: date('Y-m-d');

		$total = $this->inv_pj
			->where('DATE(TGL_TRX)', $tanggal)
			->countAllResults();

		$latest = $this->inv_pj
			->select('id_inv')
			->where('DATE(TGL_TRX)', $tanggal)
			->orderBy("CAST(SUBSTRING_INDEX(id_inv, '-', -1) AS UNSIGNED)", 'DESC', false)
			->first();

		$lastId = is_array($latest) ? ($latest['id_inv'] ?? '') : ($latest->id_inv ?? '');

		return $this->response->setJSON([
			'total'   => (int) $total,
			'last_id' => (string) $lastId
		]);
	}

	//END CONTROLLER LIVE ORDER========================================


	// CONTROLLER GARANSI===================================

	public function viewdata_garansi()
	{
		$viewdata = $this->inv_pj->table('inv_penjualan')->select('id_inv, TGL_TRX, inv_ol')->orderBy('TGL_TRX', 'ASC');
		// $viewdata = $this->garansi->table('garansi')->select('id_inv, TGL_TRX, garansi.TGL_HABIS, garansi.STATUS')->join('inv_penjualan', 'garansi.INV_PENJUALAN = inv_penjualan.id_inv');
		return DataTable::of($viewdata)->add('edit', function ($row) {
			return '<a href="/transaksi/garansi_detail?invoice=' . $row->id_inv . '" class="view-garansi"><button class="btn btn-warning btn-sm ti-pencil-alt " type="button" onclick="show_garansi()"></button></a>';
		})->toJson(true);
	}

	public function garansi_detail()
	{
		if ($this->request->isAJAX()) {
			$invoice = $this->request->getVar('invoice');
			$result = $this->garansi->show_garansi($invoice);
			return json_encode($result);
		}
		// var_dump($invoice);
	}

	public function update_garansi()
	{
		$tgl_habis = $this->request->getVar('tgl_habis');
		$inv_penjualan = $this->request->getVar('inv_penjualan');
		$id_penjualan = $this->request->getVar('id_penjualan');
		// var_dump(count($tgl_habis));
		$data = [];
		for ($i = 0; $i < count($tgl_habis); $i++) {
			$data[] = [
				'ID_PENJUALAN' => $id_penjualan[$i],
				'INV_PENJUALAN' => $inv_penjualan[$i],
				'TGL_HABIS' => $tgl_habis[$i],
				// 'STATUS' => $this->request->getVar('status')[$i],
			];
		}
		if (!empty($data)) {
			$this->garansi->updateBatch($data, 'ID_PENJUALAN');
		}

		return json_encode(['status' => 'success']);
	}

	public function set_garansi_masal()
	{
		if (!$this->request->isAJAX()) {
			return $this->response->setStatusCode(400)->setJSON([
				'status' => 'error',
				'message' => 'Permintaan tidak valid.',
			]);
		}

		$db = \Config\Database::connect();
		$updated = $db->table('garansi')
			->set('TGL_HABIS', 'DATE_ADD(TGL_BELI, INTERVAL 1 YEAR)', false)
			->where('TGL_HABIS', '0000-00-00')
			->where('TGL_BELI !=', '0000-00-00')
			->update();

		if (!$updated) {
			return $this->response->setStatusCode(500)->setJSON([
				'status' => 'error',
				'message' => 'Gagal memperbarui tanggal garansi.',
			]);
		}

		return $this->response->setJSON([
			'status' => 'success',
			'updated_rows' => $db->affectedRows(),
		]);
	}

	// END CONTROLLER GARANSI======================================

	// CONTROLLER SERVICE & RETURN===================================
	public function serviceReturn()
	{
		$data = [
			'tittle' => 'Service & Return - VSKomputer',
			'nonota' => $this->service->getNextInvoiceNota(),
		];
		return view('/transaksi/return', $data);
	}

	public function saveService()
	{
		if ($this->request->isAJAX()) {
			$this->service->insert([
				'NOSURAT' => $this->request->getVar('no_surat'),
				'TGL_INPUT' => $this->request->getVar('tanggal'),
				'INVOICE_NOTA' => $this->request->getVar('invoice'),
				'REF_MP' => $this->request->getVar('ref'),
				'TGL_BELI' => $this->request->getVar('garansi'),
				'NAMA' => $this->request->getVar('diterima_dari'),
				'NOHP' => $this->request->getVar('no_hp'),
				'BARANG' => $this->request->getVar('namabarang'),
				'RETURN_QTY' => $this->request->getVar('qty_barang_return'),
				'KELENGKAPAN' => $this->request->getVar('kelengkapan'),
				'KERUSAKAN' => $this->request->getVar('kerusakan'),
				'KETERANGAN' => 'on process'
			]);
			return json_encode(['status' => 'success']);
		}
	}

	public function noNota()
	{
		if ($this->request->isAJAX()) {
			$result = $this->service->getNextInvoiceNota();
			return json_encode($result);
		}
	}

	public function TampilBarangReturn()
	{
		$viewdata = $this->inv_pj->table('inv_penjualan')->select('id_inv, TGL_TRX, inv_ol')->orderBy('TGL_TRX', 'DESC');
		return DataTable::of($viewdata)->add('tambah', function ($row) {
			return '<a href="/Transaksi/addreturn?invoice=' . $row->id_inv . '" class="add_return"><button class="btn btn-primary btn-sm mdi mdi-plus" type="button" onclick="tambahBarangReturn()"></button></a>';
		})->add('detail', function ($row) {
			return '<a href="/Transaksi/detailtransaksi?invoice=' . $row->id_inv . '" class="detail_return"><button class="btn btn-info btn-sm mdi mdi-eye" type="button" onclick="detailTransaksi()"></button></a>';
		})->toJson(true);
	}

	public function ListBarangReturn()
	{
		$viewdata = $this->service->table('service')->select('NOSURAT, TGL_INPUT, INVOICE_NOTA, NAMA, NOHP, KETERANGAN')->orderBy('TGL_INPUT', 'ASC')->groupBy('NOSURAT');
		return DataTable::of($viewdata)->add('view', function ($row) {
			return '<a href="/Transaksi/viewreturn?nota=' . $row->NOSURAT . '" class="view_return"><button class="btn btn-primary btn-sm mdi mdi-view-list" type="button" onclick="viewReturn()"></button></a>';
		})->add('edit', function ($row) {
			return '<a href="/Transaksi/editreturn?nota=' . $row->NOSURAT . '" class="edit_return"><button class="btn btn-warning btn-sm mdi mdi-pencil" type="button" onclick="editReturn()"></button></a>';
		})->add('print', function ($row) {
			return '<a href="/transaksi/return_service/print/' . $row->NOSURAT . '" class="print_return" target="_blank"><button class="btn btn-info btn-sm mdi mdi-printer" type="button" onclick=""></button></a>';
		})->add('delete', function ($row) {
			return '<a href="/Transaksi/deletereturn?nota=' . $row->NOSURAT . '" class="delete_return"><button class="btn btn-danger btn-sm mdi mdi-delete" type="button" onclick="deletelistReturn()"></button></a>';
		})->toJson(true);
	}

	public function save_editreturn()
	{
		if ($this->request->isAJAX()) {
			$nomor = $this->request->getVar('edit_return_id');
			$data = [
				'KETERANGAN' => $this->request->getVar('edit_return_status'),
			];
			$this->service->updateStatusReturn($nomor, $data);
			return json_encode(['status' => 'success']);
		}
	}

	public function deletereturn()
	{
		if ($this->request->isAJAX()) {
			$invoice = $this->request->getVar('nota');
			$result = $this->service->where('NOSURAT', $invoice)->delete();
			return json_encode($result);
		}
	}

	public function addreturn()
	{
		if ($this->request->isAJAX()) {
			$invoice = $this->request->getVar('invoice');
			$result = $this->inv_pj->show_edit_inv($invoice);
			return json_encode($result);
		}
	}

	public function detailtransaksi()
	{
		if ($this->request->isAJAX()) {
			$invoice = $this->request->getVar('invoice');
			$result = $this->penjualanID->GetListNota($invoice);
			return json_encode($result);
		}
	}

	public function printreturn(mixed $no) //FUNCTICON DI ROUTE
	{
		// $invnota = $this->request->getVar('inv');
		$invoice_surat = $this->service->printSuratReturn($no);
		$data = [
			'tittle' => 'Print Return ' . $no,
			'viewsuratreturn' => $invoice_surat,
		];
		// var_dump($data['viewnota']);
		return view('/transaksi/printreturn', $data);
	}

	public function showService()
	{
		if ($this->request->isAJAX()) {
			$nomor = $this->request->getVar('no_surat');
			$result = $this->service->showSuratReturn($nomor);
			return json_encode($result);
		}
	}
	// END CONTROLLER SERVICE & RETURN===================================


	public function garansi()
	{
		$data = [
			'tittle' => 'Garansi - VSKomputer'
		];
		return view('/transaksi/garansi', $data);
	}

	// CONTROLLER SURAT JALAN===================================
	public function suratJalan()
	{
		$data = [
			'tittle' => 'Surat Jalan - VSKomputer'
		];
		return view('/transaksi/surat_jalan', $data);
	}

	public function NoSuratJalanService()
	{
		if ($this->request->isAJAX()) {
			$result = $this->suratjalan->RandomNumber();
			return json_encode($result);
		}
	}

	public function NoSuratJalanPengiriman()
	{
		if ($this->request->isAJAX()) {
			$result = $this->suratjalan->RandomNumberPengiriman();
			return json_encode($result);
		}
	}

	public function view_invoice_suratjalan()
	{
		$viewdata = $this->penjualanID->listInvoiceSuratJalan();
		return DataTable::of($viewdata)->toJson(true);
	}

	public function detail_invoice_suratjalan()
	{
		$invoiceValue = $this->request->getGet('invoice');
		if (!is_string($invoiceValue) || trim($invoiceValue) === '') {
			return $this->response->setStatusCode(422)->setJSON([
				'status' => 'error',
				'message' => 'Nomor invoice wajib diisi.'
			]);
		}

		$items = $this->penjualanID->itemsInvoiceSuratJalan(trim($invoiceValue));
		if ($items === []) {
			return $this->response->setStatusCode(404)->setJSON([
				'status' => 'error',
				'message' => 'Barang untuk invoice tersebut tidak ditemukan.'
			]);
		}

		return $this->response->setJSON($items);
	}

	public function saveSuratJalanPengiriman()
	{
		if (!$this->request->isAJAX()) {
			return $this->response->setStatusCode(400)->setJSON([
				'status' => 'error',
				'message' => 'Permintaan tidak valid.'
			]);
		}

		$input = $this->request->getJSON(true);
		if (!is_array($input)) {
			return $this->response->setStatusCode(400)->setJSON([
				'status' => 'error',
				'message' => 'Data surat jalan tidak valid.'
			]);
		}

		$nomorValue = $input['no_suratpengiriman'] ?? '';
		$tanggalValue = $input['tanggal'] ?? '';
		$kepadaValue = $input['kepada'] ?? '';
		$alamatValue = $input['alamat'] ?? '';
		$keteranganValue = $input['keterangan'] ?? '';
		$colyValue = $input['coly'] ?? null;
		$nomor = is_scalar($nomorValue) ? trim((string) $nomorValue) : '';
		$tanggal = is_scalar($tanggalValue) ? trim((string) $tanggalValue) : '';
		$kepada = is_scalar($kepadaValue) ? trim((string) $kepadaValue) : '';
		$alamat = is_scalar($alamatValue) ? trim((string) $alamatValue) : '';
		$keterangan = is_scalar($keteranganValue) ? trim((string) $keteranganValue) : '';
		$coly = is_scalar($colyValue)
			? filter_var($colyValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
			: false;
		$items = $input['items'] ?? null;

		$date = \DateTime::createFromFormat('!Y-m-d', $tanggal);
		if (
			!preg_match('/^SJ-VSC-\d+$/', $nomor)
			|| !$date
			|| $date->format('Y-m-d') !== $tanggal
			|| $kepada === ''
			|| strlen($kepada) > 256
			|| $alamat === ''
			|| strlen($alamat) > 256
			|| strlen($keterangan) > 256
			|| $coly === false
			|| !is_array($items)
			|| count($items) === 0
		) {
			return $this->response->setStatusCode(422)->setJSON([
				'status' => 'error',
				'message' => 'Lengkapi nomor, tanggal, penerima, alamat, total coly, dan minimal satu barang.'
			]);
		}

		if ($this->suratjalan->where('SURAT_NOMOR', $nomor)->first()) {
			return $this->response->setStatusCode(409)->setJSON([
				'status' => 'error',
				'message' => 'Nomor surat jalan sudah digunakan. Muat ulang halaman untuk nomor baru.'
			]);
		}

		$rows = [];
		$saleLineIds = [];
		foreach ($items as $item) {
			if (!is_array($item)) {
				return $this->response->setStatusCode(422)->setJSON([
					'status' => 'error',
					'message' => 'Format barang tidak valid.'
				]);
			}

			$invoiceIdValue = $item['invoice_id'] ?? '';
			$saleIdValue = $item['penjualan_id'] ?? '';
			$qtyValue = $item['qty'] ?? null;
			$barangValue = $item['barang'] ?? '';
			if (!is_scalar($invoiceIdValue) || !is_scalar($saleIdValue) || !is_scalar($qtyValue) || !is_scalar($barangValue)) {
				return $this->response->setStatusCode(422)->setJSON([
					'status' => 'error',
					'message' => 'Data barang tidak valid.'
				]);
			}

			$invoiceId = trim((string) $invoiceIdValue);
			$saleId = trim((string) $saleIdValue);
			$barang = trim((string) $barangValue);
			$qty = false;

			if ($invoiceId !== '') {
				$saleId = filter_var($saleId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
				if ($saleId === false) {
					return $this->response->setStatusCode(422)->setJSON([
						'status' => 'error',
						'message' => 'Detail barang invoice tidak valid.'
					]);
				}
				if (isset($saleLineIds[$saleId])) {
					return $this->response->setStatusCode(422)->setJSON([
						'status' => 'error',
						'message' => 'Barang invoice yang sama tidak dapat ditambahkan lebih dari satu kali.'
					]);
				}
				$saleLineIds[$saleId] = true;

				$saleItem = $this->penjualanID->itemInvoiceSuratJalan($invoiceId, $saleId);
				if (!$saleItem) {
					return $this->response->setStatusCode(422)->setJSON([
						'status' => 'error',
						'message' => 'Barang pada invoice ' . $invoiceId . ' tidak ditemukan.'
					]);
				}
				$barang = trim((string) ($saleItem['NAMA_BARANG'] ?? ''));
				$qty = filter_var($saleItem['JUMLAH_BELI'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			} else {
				$qty = filter_var($qtyValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
			}

			if ($qty === false) {
				return $this->response->setStatusCode(422)->setJSON([
					'status' => 'error',
					'message' => 'Jumlah barang harus bilangan bulat lebih dari nol.'
				]);
			}

			if ($barang === '' || strlen($barang) > 256) {
				return $this->response->setStatusCode(422)->setJSON([
					'status' => 'error',
					'message' => 'Nama barang wajib diisi dan maksimal 256 karakter.'
				]);
			}

			$rows[] = [
				'SURAT_NOMOR' => $nomor,
				'SURAT_TYPE' => 'kirim',
				'SURAT_TANGGAL' => $tanggal,
				'SURAT_KEPADA' => $kepada,
				'SURAT_ALAMAT' => $alamat,
				'SURAT_BARANG' => $barang,
				'SURAT_QTY' => $qty,
				'SURAT_KETERANGAN' => $keterangan !== '' ? $keterangan : null,
				'SURAT_COLY' => $coly,
				'SURAT_STATUS' => 'Proses',
				'SURAT_INVOICE' => $invoiceId !== '' ? $invoiceId : null
			];
		}

		$db = \Config\Database::connect();
		$db->transBegin();
		$inserted = $this->suratjalan->insertBatch($rows);
		if ($inserted === false || !$db->transStatus()) {
			$db->transRollback();
			return $this->response->setStatusCode(500)->setJSON([
				'status' => 'error',
				'message' => 'Surat jalan gagal disimpan.'
			]);
		}
		$db->transCommit();

		return $this->response->setJSON([
			'status' => 'success',
			'no_surat' => $nomor,
			'message' => 'Surat jalan berhasil disimpan.'
		]);
	}

	public function getBarangService()
	{
		if ($this->request->isAJAX()) {
			$result = $this->masterbarang->showCariBarang();
			return json_encode($result);
		}
	}

	public function saveSuratJalanService()
	{
		if ($this->request->isAJAX()) {
			$this->suratjalan->insert([
				'SURAT_NOMOR' => $this->request->getVar('no_suratservice'),
				'SURAT_TYPE' => 'Service',
				'SURAT_TANGGAL' => $this->request->getVar('tanggal-surat-service'),
				'SURAT_KEPADA' => $this->request->getVar('kepada-suratjalan-service'),
				'SURAT_BARANG' => $this->request->getVar('sj-service-namabarang'),
				'SURAT_QTY' => $this->request->getVar('sj-service-qty'),
				'SURAT_KETERANGAN' => $this->request->getVar('kelengkapan-suratjalan-service'),
				'SURAT_SERIAL' => $this->request->getVar('serialnumber-suratjalan-service'),
				'SURAT_KERUSAKAN' => $this->request->getVar('kerusakan-suratjalan-service'),
				'SURAT_STATUS' => 'Proses'
			]);
			return json_encode(['status' => 'success']);
		}
	}

	public function Ctrl_showSuratJalanService()
	{
		if ($this->request->isAJAX()) {
			$nomor = $this->request->getVar('no_suratservice');
			$result = $this->suratjalan->showSuratJalanServiceByNumber($nomor);
			return json_encode($result);
		}
	}

	public function printsurat(mixed $no) //FUNCTICON DI ROUTE
	{
		// $invnota = $this->request->getVar('inv');
		$nomor_surat = $this->suratjalan->printSuratJalanService($no);
		$data = [
			'tittle' => 'Print Surat Jalan ' . $no,
			'viewsuratjalan' => $nomor_surat,
		];
		// var_dump($data['viewnota']);
		return view('/transaksi/printsj', $data);
	}

	public function printSuratPengiriman(string $no)
	{
		$suratjalan = $this->suratjalan->printSuratJalanPengiriman($no);
		if ($suratjalan === []) {
			throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
		}

		return view('/transaksi/print_surat_jalan_pengiriman', [
			'tittle' => 'Print Surat Jalan ' . $no,
			'viewsuratjalan' => $suratjalan
		]);
	}

	public function view_daftar_suratjalan()
	{
		$type = $this->request->getGet('surat_type');
		$viewdata = $this->suratjalan->table('surat_jalan');

		if ($type === 'kirim') {
			$viewdata
				->select('MAX(ID_SURAT) AS ID_SURAT', false)
				->select('MAX(SURAT_TYPE) AS SURAT_TYPE', false)
				->select('SURAT_NOMOR', false)
				->select('MAX(SURAT_TANGGAL) AS SHIPMENT_DATE', false)
				->select('MAX(SURAT_KEPADA) AS SHIPMENT_RECIPIENT', false)
				->select('MAX(SURAT_ALAMAT) AS SHIPMENT_ADDRESS', false)
				->select("GROUP_CONCAT(SURAT_BARANG ORDER BY ID_SURAT SEPARATOR ', ') AS SHIPMENT_ITEMS", false)
				->select("GROUP_CONCAT(DISTINCT NULLIF(SURAT_INVOICE, '') SEPARATOR ', ') AS SHIPMENT_INVOICES", false)
				->select('SUM(SURAT_QTY) AS SHIPMENT_QTY', false)
				->select('MAX(SURAT_COLY) AS SHIPMENT_COLY', false)
				->select('MAX(SURAT_KETERANGAN) AS SHIPMENT_NOTE', false)
				->select('MAX(SURAT_KERUSAKAN) AS SHIPMENT_DAMAGE', false)
				->select('MAX(SURAT_STATUS) AS SHIPMENT_STATUS', false)
				->select('MAX(SURAT_TGL_TERIMA) AS SHIPMENT_DATE_RECEIVED', false)
				->where('SURAT_TYPE', 'kirim')
				->groupBy('SURAT_NOMOR')
				->orderBy('SHIPMENT_DATE', 'DESC');
		} else {
			$viewdata->select(
				'ID_SURAT, SURAT_TYPE, SURAT_NOMOR, SURAT_TANGGAL, SURAT_KEPADA, SURAT_ALAMAT, SURAT_BARANG, SURAT_INVOICE, SURAT_QTY, SURAT_COLY, SURAT_KETERANGAN, SURAT_KERUSAKAN, SURAT_STATUS, SURAT_TGL_TERIMA'
			);
			if ($type === 'Service') {
				$viewdata->where('SURAT_TYPE', 'Service');
			}
			$viewdata->orderBy('SURAT_TANGGAL', 'DESC');
		}

		return DataTable::of($viewdata)->add('edit', function ($row) {
			if ($row->SURAT_TYPE === 'kirim') {
				return '';
			}
			return '<a href="/Transaksi/edit?id=' . $row->ID_SURAT . '" class="edit_SJ"><button class="btn btn-warning btn-sm ti-pencil-alt" type="button" onclick="edit_sj_service()"></button></a>';
		})->add('print', function ($row) {
			if ($row->SURAT_TYPE === 'kirim') {
				return '<a href="/transaksi/suratjalan/printpengiriman/' . rawurlencode($row->SURAT_NOMOR) . '" class="print_SJ" target="_blank"><button class="btn btn-info btn-sm ti-printer" type="button"></button></a>';
			}
			return '<a href="/Transaksi/printsurat/' . $row->SURAT_NOMOR . '" class="print_SJ" target="_blank"><button class="btn btn-info btn-sm ti-printer" type="button"></button></a>';
		})->add('delete', function ($row) {
			return '<a href="/Transaksi/delete?id=' . $row->SURAT_NOMOR . '" class="delete_SJ"><button class="btn btn-danger btn-sm ti-trash" type="button" onclick="delete_sj_service()"></button></a>';
		})->toJson(true);
	}

	public function delete()
	{
		if ($this->request->isAJAX()) {
			$id = $this->request->getVar('id');
			$this->suratjalan->deleteSuratJalanService($id);
			$result = ['status' => 'success'];
			return json_encode($result);
		}
	}

	public function edit()
	{
		if ($this->request->isAJAX()) {
			$nomor = $this->request->getGet('id');
			$result = $this->suratjalan->showSuratJalanService($nomor);
			return json_encode($result);
		}
	}

	public function save_edit_suratjalan_service()
	{
		if ($this->request->isAJAX()) {
			$nomor = $this->request->getVar('edit_suratjalan_id');
			$data = [
				'SURAT_STATUS' => $this->request->getVar('edit_suratjalan_status'),
				'SURAT_TGL_TERIMA' => $this->request->getVar('edit_suratjalan_tgl_terima')
			];
			$this->suratjalan->updateSuratJalanService($nomor, $data);
			return json_encode(['status' => 'success']);
		}
	}

	// END CONTROLLER SURAT JALAN===================================

	// CONTROLLER PROFORMA INVOICE===================================
	public function proforma()
	{
		$data = [
			'tittle' => 'Proforma Invoice - VSKomputer',
			'autonumPJ' => $this->inv_pj->invoicepj(),
		];
		return view('/transaksi/proforma', $data);
	}

	public function cetak_proforma()
	{
		$json = $this->request->getPost('data_proforma_json');
		$data['proforma'] = json_decode($json, true);

		return view('/transaksi/print_proforma', $data);
	}
	// END CONTROLLER PROFORMA INVOICE===================================
}
