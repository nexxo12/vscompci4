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
use App\Models\Kategori;
use \Hermawan\DataTables\DataTable;


class Master extends BaseController
{
	protected Pembelian $pembelian;
	protected Masterbarang $masterbarang;
	protected Supplier $supplier;
	protected InvPenjualan $inv_pj;
	protected Customer $customer;
	protected Listpenjualan $list_pj;
	protected PenjualanModel $penjualanID;
	protected Garansi $garansi;
	protected Kategori $kategori;
	public function __construct()
	{
		$this->pembelian = new Pembelian();
		$this->masterbarang = new Masterbarang();
		$this->supplier = new Supplier();
		$this->inv_pj = new InvPenjualan();
		$this->kategori = new Kategori();
		$this->customer = new Customer();
		$this->list_pj = new Listpenjualan();
		$this->penjualanID = new PenjualanModel();
		$this->garansi = new Garansi();
	}
	public function barang()
	{
		$data = [
			'tittle' => 'Master Barang - VSKomputer',
			'kategori' => $this->kategori->showkategori(),
			'total_modal' => $this->masterbarang->showModalBarangbyStok(),
			'total_master' => $this->masterbarang->showJumlahisiTable()
		];
		return view('/master/masterBarang', $data);
	}

	public function save_masterbarang()
	{
		if ($this->request->isAJAX()) {
			if (is_periode_locked(date('Y-m-d'))) {
				return $this->response->setStatusCode(409)->setJSON(['status' => 'error', 'message' => get_lock_message(date('Y-m-d'))]);
			}
			$db = \Config\Database::connect();
			$kategoriId = (string) $this->request->getVar('kategori');
			if ($kategoriId === '__INVENTARIS__') {
				$row = $db->table('kategori')->select('ID_KATEGORI')->where('LOWER(TRIM(KATEGORI))', 'inventaris')->get()->getRowArray();
				if ($row) {
					$kategoriId = (string) $row['ID_KATEGORI'];
				} else {
					$db->table('kategori')->insert(['KATEGORI' => 'Inventaris']);
					$kategoriId = (string) $db->insertID();
				}
			}
			$db->transStart();
			$inserted = $this->masterbarang->insert([
				'ID_BARANG' => $this->request->getVar('idbarang'),
				'ID_KATEGORI' => $kategoriId,
				'NAMA_BARANG' => $this->request->getVar('namabarang'),
				'STOK' => 0,
				'SATUAN' => 'unit',
			]);
			$synced = $db->query(
				'INSERT INTO stok_gudang (ID_BARANG, ID_GUDANG, STOK) VALUES (?, 1, 0) ' .
				'ON DUPLICATE KEY UPDATE STOK = VALUES(STOK)',
				[$this->request->getVar('idbarang')]
			);
			$completed = $db->transComplete();
			if ($inserted === false || $synced === false || !$completed || $db->transStatus() === false) {
				return $this->response->setStatusCode(500)->setJSON([
					'status' => 'error',
					'message' => 'Barang atau stok gudang utama gagal disimpan.',
				]);
			}
			log_aktivitas('master_barang', 'CREATE', (string) $this->request->getVar('idbarang'), 'Menambahkan master barang', null, [
				'ID_BARANG' => $this->request->getVar('idbarang'),
				'ID_KATEGORI' => $this->request->getVar('kategori'),
				'NAMA_BARANG' => $this->request->getVar('namabarang'),
			]);
			$result = ['status' => 'success'];
			return json_encode($result);
		}
	}

	public function refreshid_masterbarang()
	{
		if ($this->request->isAJAX()) {
			$result = $this->masterbarang->MasterBarangID();
			return json_encode($result);
		}
	}

	public function view_masterbarang()
	{
		$viewdata = $this->masterbarang->table('master_barang')
			->select('master_barang.ID_BARANG, kategori.KATEGORI, NAMA_BARANG, master_barang.STOK, master_barang.SATUAN, master_barang.G_TOTAL, master_barang.HARGA_JUAL, COALESCE(stok_retur.STOK, 0) AS STOK_RETUR, COALESCE(stok_inventaris.STOK, 0) AS STOK_INVENTARIS', false)
			->join('kategori', 'kategori.ID_KATEGORI = master_barang.ID_KATEGORI')
			->join('stok_gudang stok_retur', 'stok_retur.ID_BARANG = master_barang.ID_BARANG AND stok_retur.ID_GUDANG = 2', 'left')
			->join('stok_gudang stok_inventaris', 'stok_inventaris.ID_BARANG = master_barang.ID_BARANG AND stok_inventaris.ID_GUDANG = 3', 'left')
			->where('NOT ' . barang_aset_murni_condition('master_barang'), null, false)
			->orderBy('master_barang.ID_BARANG', 'DESC');

		$stockFilter = $this->request->getGet('filter_stok');
		if (!is_string($stockFilter)) {
			$stockFilter = $this->request->getPost('filter_stok');
		}
		if ($stockFilter === 'positive') {
			$viewdata->where('master_barang.STOK >', 0);
		}

		return DataTable::of($viewdata)->edit('STOK', function ($row) {
			$stock = (int) $row->STOK;
			$returnStock = (int) $row->STOK_RETUR;
			$inventoryStock = (int) $row->STOK_INVENTARIS;
			return $stock . ($returnStock > 0
				? '<br><small class="badge badge-warning">Retur: ' . $returnStock . ' Unit</small>'
				: '') . ($inventoryStock > 0
				? '<br><small class="badge badge-info">Inventaris: ' . $inventoryStock . ' Unit</small>'
				: '');
		})->add('aksi', function ($row) {
			$itemId = rawurlencode((string) $row->ID_BARANG);
			return '<a href="/master/edit_barang?id=' . $itemId . '" class="edit-barang"><button class="btn btn-warning btn-sm ti-pencil-alt " type="button" onclick="edit_barang()"></button></a> ' .
				'<a href="/kartu-stok?barang=' . $itemId . '" target="_blank" rel="noopener noreferrer" title="Riwayat kartu stok" aria-label="Riwayat kartu stok"><button class="btn btn-info btn-sm ti-time" type="button" title="Riwayat kartu stok" aria-label="Riwayat kartu stok"></button></a>';
		})->add('delete', function ($row) {
			return '<a href="/master/delete?id=' . $row->ID_BARANG . '" class="delete-barang"><button class="btn btn-danger btn-sm ti-trash " type="button" onclick="delete_barang()"></button></a>';
		})->toJson(true);
	}

	public function showBarangbyStok()
	{
		$viewdata = $this->masterbarang->table('master_barang')
			->select('master_barang.ID_BARANG, kategori.KATEGORI, NAMA_BARANG, STOK, master_barang.SATUAN')
			->select("REGEXP_REPLACE(master_barang.NAMA_BARANG, '^[^[:alnum:]]+', '') AS NAMA_BARANG_URUT", false)
			->select('COALESCE(master_barang.HARGA_BELI_MASTER, 0) AS HARGA_BELI_MASTER', false)
			->select('COALESCE(master_barang.STOK, 0) * COALESCE(master_barang.HARGA_BELI_MASTER, 0) AS TOTAL_HARGA', false)
			->join('kategori', 'kategori.ID_KATEGORI = master_barang.ID_KATEGORI', 'left')
			->where('master_barang.STOK >', 0)
			->where('NOT ' . barang_aset_murni_condition('master_barang'), null, false);
		return DataTable::of($viewdata)->addNumbering('nomor')->toJson(true);
	}

	public function edit_barang()
	{
		$idbarang = $this->request->getVar('id');
		$result = $this->masterbarang->showbarangbyid($idbarang);
		return json_encode($result);
	}

	public function save_edit_barang()
	{
		if ($this->request->isAJAX()) {
			if (is_periode_locked(date('Y-m-d'))) {
				return $this->response->setStatusCode(409)->setJSON(['status' => 'error', 'message' => get_lock_message(date('Y-m-d'))]);
			}
			$idbarang = $this->request->getVar('kode-barang-edit');
			$oldData = $this->masterbarang->showbarangbyid($idbarang);
			$oldData = $oldData[0] ?? null;
			$stokValue = $this->request->getVar('stok-barang-edit');
			$hargaBeliValue = $this->request->getVar('harga-beli-terbaru-edit');
			$isKasir = strtolower(trim((string) session()->get('LEVEL'))) === 'kasir';
			$existing = null;
			if ($isKasir) {
				$existing = $this->masterbarang->showbarangbyid($idbarang);
				if (empty($existing)) {
					return $this->response->setStatusCode(404)->setJSON([
						'status' => 'error',
						'message' => 'Data barang tidak ditemukan.',
					]);
				}
				$existing = $existing[0];
				$stokValue = $existing['STOK'];
				$hargaBeliValue = $existing['HARGA_BELI_MASTER'];
			}
			$stok = is_scalar($stokValue)
				? filter_var($stokValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]])
				: false;
			$hargaBeli = is_scalar($hargaBeliValue) && is_numeric($hargaBeliValue)
				? (float) $hargaBeliValue
				: false;

			if (
				!is_string($idbarang) || trim($idbarang) === ''
				|| $stok === false
				|| $hargaBeli === false || !is_finite($hargaBeli) || $hargaBeli < 0
			) {
				return $this->response->setStatusCode(422)->setJSON([
					'status' => 'error',
					'message' => 'Stok dan harga beli harus berupa angka valid.',
				]);
			}

			$stok = (int) $stok;
			$kategoriId = (string) $this->request->getVar('kategori-barang-edit');
			if ($kategoriId === '__INVENTARIS__') {
				$db = \Config\Database::connect();
				$row = $db->table('kategori')->select('ID_KATEGORI')->where('LOWER(TRIM(KATEGORI))', 'inventaris')->get()->getRowArray();
				if ($row) {
					$kategoriId = (string) $row['ID_KATEGORI'];
				} else {
					$db->table('kategori')->insert(['KATEGORI' => 'Inventaris']);
					$kategoriId = (string) $db->insertID();
				}
			}
			$data = [
				'ID_BARANG' => $idbarang,
				'ID_KATEGORI' => $kategoriId,
				'NAMA_BARANG' => $this->request->getVar('nama-barang-edit'),
				'STOK' => (int) $stok,
				'SATUAN' => $this->request->getVar('satuan-barang-edit'),
				'HARGA_BELI_MASTER' => (float) $hargaBeli,
				'HARGA_JUAL' => $isKasir
					? ($existing['HARGA_JUAL'] ?? null)
					: $this->request->getVar('harga-jual-rekomendasi-edit'),
				'G_TOTAL' => (float) ((int) $stok * (float) $hargaBeli),
			];
			$db = \Config\Database::connect();
			if (!$db->transBegin()) {
				return $this->response->setStatusCode(500)->setJSON([
					'status' => 'error',
					'message' => 'Transaksi perubahan barang tidak dapat dimulai.',
				]);
			}
			$lockedProduct = $db->query(
				'SELECT STOK FROM master_barang WHERE ID_BARANG = ? FOR UPDATE',
				[$idbarang]
			)->getRowArray();
			if (!$lockedProduct) {
				$db->transRollback();
				return $this->response->setStatusCode(404)->setJSON([
					'status' => 'error',
					'message' => 'Data barang tidak ditemukan.',
				]);
			}
			$stockRow = $db->query(
				'SELECT STOK FROM stok_gudang WHERE ID_BARANG = ? AND ID_GUDANG = 1 FOR UPDATE',
				[$idbarang]
			)->getRowArray();
			$oldStock = (int) ($stockRow['STOK'] ?? $lockedProduct['STOK'] ?? 0);
			$updated = $this->masterbarang->update($idbarang, $data);
			$stockUpdated = $db->query(
				'INSERT INTO stok_gudang (ID_BARANG, ID_GUDANG, STOK) VALUES (?, 1, ?) ' .
				'ON DUPLICATE KEY UPDATE STOK = VALUES(STOK)',
				[$idbarang, (int) $stok]
			);
			$ledgerUpdated = true;
			if ($oldStock !== (int) $stok) {
				$ledgerUpdated = $db->table('kartu_stok')->insert([
					'ID_BARANG' => $idbarang,
					'ID_GUDANG' => 1,
					'JENIS_MUTASI' => 'KOREKSI',
					'REF_NO' => 'EDIT-' . $idbarang . '-' . date('YmdHis'),
					'STOK_AWAL' => $oldStock,
					'QTY_MASUK' => (int) $stok > $oldStock ? (int) $stok - $oldStock : 0,
					'QTY_KELUAR' => (int) $stok < $oldStock ? $oldStock - (int) $stok : 0,
					'STOK_AKHIR' => (int) $stok,
					'HARGA_MODAL' => (float) $hargaBeli,
					'KETERANGAN' => 'Koreksi stok dari master barang',
					'ID_LOGIN' => is_scalar(session('ID_LOGIN')) ? (int) session('ID_LOGIN') : null,
				]);
			}
			if ($updated === false || $stockUpdated === false || $ledgerUpdated === false || $db->transStatus() === false) {
				$db->transRollback();
				return $this->response->setStatusCode(500)->setJSON([
					'status' => 'error',
					'message' => 'Data barang, stok gudang utama, atau kartu stok gagal diperbarui.',
				]);
			}
			if (!$db->transCommit() || $db->transStatus() === false) {
				$db->transRollback();
				return $this->response->setStatusCode(500)->setJSON([
					'status' => 'error',
					'message' => 'Perubahan barang gagal dikonfirmasi.',
				]);
			}
			log_aktivitas('master_barang', 'UPDATE', (string) $idbarang, 'Mengubah data dan harga master barang', $oldData, $data);
			$result = ['status' => 'success'];
			return json_encode($result);
		}
	}

	public function delete()
	{
		if ($this->request->isAJAX()) {
			if (is_periode_locked(date('Y-m-d'))) {
				return $this->response->setStatusCode(409)->setJSON(['status' => 'error', 'message' => get_lock_message(date('Y-m-d'))]);
			}
			$idbarang = $this->request->getVar('id');
			$oldData = $this->masterbarang->showbarangbyid($idbarang);
			if ($this->masterbarang->delete($idbarang)) {
				log_aktivitas('master_barang', 'DELETE', is_scalar($idbarang) ? (string) $idbarang : null, 'Menghapus master barang', $oldData[0] ?? null, null);
			}
			$result = ['status' => 'success'];
			return json_encode($result);
		}
	}

	public function save_kategori()
	{
		if ($this->request->isAJAX()) {
			$this->kategori->insert([
				'KATEGORI' => $this->request->getVar('input-kategori'),
			]);
			$result = ['status' => 'success'];
			return json_encode($result);
		}
	}

	// ====================================================================

	public function customer()
	{
		$data = [
			'tittle' => 'Master Customer - VSKomputer',
			'id_pelanggan' => $this->customer->generateIdCustomer(),
		];
		return view('/master/masterCust', $data);
	}

	public function viewdata_customer()
	{
		if ($this->request->isAJAX()) {
			$db      = \Config\Database::connect();
			$builder = $db->table('pelanggan')
				->select('ID_PELANGGAN, NAMA, ALAMAT_CUST, HP')
				// Urutkan secara numerik agar ID "10" tampil di atas "9" meski bertipe varchar
				->orderBy('CAST(ID_PELANGGAN AS UNSIGNED)', 'DESC', false);

			return DataTable::of($builder)
				->add('action', function ($row) {
					return '
                        <button type="button" class="btn btn-warning btn-sm btn-edit-customer" data-id="' . esc($row->ID_PELANGGAN) . '" title="Edit Customer">
                            <i class="fa fa-edit"></i>
                        </button>
                        <button type="button" class="btn btn-danger btn-sm btn-hapus-customer" data-id="' . esc($row->ID_PELANGGAN) . '" data-nama="' . esc($row->NAMA) . '" title="Hapus Customer">
                            <i class="fa fa-trash"></i>
                        </button>
                    ';
				})
				->toJson(true);
		}
	}

	public function simpan_customer()
	{
		if ($this->request->isAJAX()) {
			$nama       = trim((string) $this->request->getPost('nama'));
			$alamatCust = trim((string) $this->request->getPost('alamat_cust'));
			$hp         = trim((string) $this->request->getPost('hp'));

			if ($nama === '') {
				return $this->response->setJSON([
					'status'  => 'error',
					'message' => 'Nama customer wajib diisi.',
				]);
			}

			// Generate ulang PK tepat saat proses simpan agar selalu akurat
			$idBaru = $this->customer->generateIdCustomer();

			$this->customer->insert([
				'ID_PELANGGAN' => $idBaru,
				'NAMA'         => $nama,
				'ALAMAT_CUST'  => $alamatCust !== '' ? $alamatCust : null,
				'HP'           => $hp !== '' ? $hp : null,
			]);

			return $this->response->setJSON([
				'status'  => 'success',
				'message' => 'Data customer berhasil disimpan.',
				'next_id' => $this->customer->generateIdCustomer(),
			]);
		}
	}

	public function edit_customer()
	{
		if ($this->request->isAJAX()) {
			$id   = $this->request->getPost('id');
			$data = $this->customer->find($id);

			return $this->response->setJSON($data);
		}
	}

	// 5. Memperbarui data customer berdasarkan ID_PELANGGAN
	public function update_customer()
	{
		if ($this->request->isAJAX()) {
			$id         = $this->request->getPost('edit_id_pelanggan');
			$nama       = trim((string) $this->request->getPost('edit_nama'));
			$alamatCust = trim((string) $this->request->getPost('edit_alamat_cust'));
			$hp         = trim((string) $this->request->getPost('edit_hp'));

			if ($nama === '') {
				return $this->response->setJSON([
					'status'  => 'error',
					'message' => 'Nama customer tidak boleh kosong.',
				]);
			}

			$this->customer->update($id, [
				'NAMA'        => $nama,
				'ALAMAT_CUST' => $alamatCust !== '' ? $alamatCust : null,
				'HP'          => $hp !== '' ? $hp : null,
			]);

			return $this->response->setJSON([
				'status'  => 'success',
				'message' => 'Data customer berhasil diperbarui.',
			]);
		}
	}

	// 6. Menghapus data customer berdasarkan ID_PELANGGAN
	public function hapus_customer()
	{
		if ($this->request->isAJAX()) {
			$id = $this->request->getPost('id');
			$this->customer->delete($id);

			return $this->response->setJSON([
				'status'  => 'success',
				'message' => 'Data customer berhasil dihapus.',
				'next_id' => $this->customer->generateIdCustomer(),
			]);
		}
	}


	// ====================================================================

	public function supplier()
	{
		$data = [
			'tittle' => 'Master Supplier - VSKomputer',
			'id_supp' => $this->supplier->generateIdSupplier(),
		];
		return view('/master/masterSupplier', $data);
	}

	// 2. Menyediakan data server-side untuk DataTables Hermawan + Tombol Edit & Delete
	public function viewdata_supplier()
	{
		if ($this->request->isAJAX()) {
			$db      = \Config\Database::connect();
			$builder = $db->table('supplier')
				->select('ID_SUPP, NAMA, ALAMAT, NO_HP, JENIS_SUPPLIER')
				->orderBy('ID_SUPP', 'DESC');

			return DataTable::of($builder)
				->edit('NAMA', function ($row) {
					$badge = strtoupper(trim((string) ($row->JENIS_SUPPLIER ?? ''))) === 'ASET_INVENTARIS'
						? '<br><small class="badge badge-info">Aset / Inventaris</small>'
						: '';
					return esc($row->NAMA) . $badge;
				})
				->add('action', function ($row) {
					return '
                        <button type="button" class="btn btn-warning btn-sm btn-edit-supplier" data-id="' . $row->ID_SUPP . '" title="Edit Supplier">
                            <i class="fa fa-edit"></i>
                        </button>
                        <button type="button" class="btn btn-danger btn-sm btn-hapus-supplier" data-id="' . $row->ID_SUPP . '" data-nama="' . esc($row->NAMA) . '" title="Hapus Supplier">
                            <i class="fa fa-trash"></i>
                        </button>
                    ';
				})
				->toJson(true);
		}
	}

	// 3. Menyimpan data supplier baru ke database
	public function simpan_supplier()
	{
		if ($this->request->isAJAX()) {
			$nama   = trim((string) $this->request->getPost('nama'));
			$alamat = trim((string) $this->request->getPost('alamat'));
			$noHp   = trim((string) $this->request->getPost('no_hp'));
			$jenisSupplier = strtoupper(trim((string) $this->request->getPost('jenis_supplier')));
			if (!in_array($jenisSupplier, ['DAGANG', 'ASET_INVENTARIS'], true)) {
				$jenisSupplier = 'DAGANG';
			}

			if ($nama === '') {
				return $this->response->setJSON([
					'status'  => 'error',
					'message' => 'Nama supplier wajib diisi.',
				]);
			}

			// Generate ulang PK tepat saat proses simpan agar akurat
			$idBaru = $this->supplier->generateIdSupplier();

			$this->supplier->insert([
				'ID_SUPP' => $idBaru,
				'NAMA'    => $nama,
				'ALAMAT'  => $alamat !== '' ? $alamat : null,
				'NO_HP'   => $noHp !== '' ? $noHp : null,
				'JENIS_SUPPLIER' => $jenisSupplier,
			]);

			return $this->response->setJSON([
				'status'  => 'success',
				'message' => 'Data supplier berhasil disimpan.',
				'next_id' => $this->supplier->generateIdSupplier(),
			]);
		}
	}

	// 4. Mengambil 1 baris data berdasarkan ID_SUPP untuk ditampilkan di Modal Edit
	public function edit_supplier()
	{
		if ($this->request->isAJAX()) {
			$id   = $this->request->getPost('id');
			$data = $this->supplier->find($id);

			return $this->response->setJSON($data);
		}
	}

	public function update_supplier()
	{
		if ($this->request->isAJAX()) {
			$id     = $this->request->getPost('edit_id_supp');
			$nama   = trim((string) $this->request->getPost('edit_nama'));
			$alamat = trim((string) $this->request->getPost('edit_alamat'));
			$noHp   = trim((string) $this->request->getPost('edit_no_hp'));
			$jenisSupplier = strtoupper(trim((string) $this->request->getPost('edit_jenis_supplier')));
			if (!in_array($jenisSupplier, ['DAGANG', 'ASET_INVENTARIS'], true)) {
				$jenisSupplier = 'DAGANG';
			}

			if ($nama === '') {
				return $this->response->setJSON([
					'status'  => 'error',
					'message' => 'Nama supplier tidak boleh kosong.',
				]);
			}

			$this->supplier->update($id, [
				'NAMA'   => $nama,
				'ALAMAT' => $alamat !== '' ? $alamat : null,
				'NO_HP'  => $noHp !== '' ? $noHp : null,
				'JENIS_SUPPLIER' => $jenisSupplier,
			]);

			return $this->response->setJSON([
				'status'  => 'success',
				'message' => 'Data supplier berhasil diperbarui.',
			]);
		}
	}

	public function hapus_supplier()
	{
		if ($this->request->isAJAX()) {
			$id = $this->request->getPost('id');
			$this->supplier->delete($id);

			return $this->response->setJSON([
				'status'  => 'success',
				'message' => 'Data supplier berhasil dihapus.',
				'next_id' => $this->supplier->generateIdSupplier(),
			]);
		}
	}
}
