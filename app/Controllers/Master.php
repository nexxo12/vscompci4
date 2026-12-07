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
			$this->masterbarang->insert([
				'ID_BARANG' => $this->request->getVar('idbarang'),
				'ID_KATEGORI' => $this->request->getVar('kategori'),
				'NAMA_BARANG' => $this->request->getVar('namabarang'),
				'STOK' => 0,
				'SATUAN' => 'unit',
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
		$viewdata = $this->masterbarang->table('master_barang')->select('master_barang.ID_BARANG, kategori.KATEGORI, NAMA_BARANG, STOK, master_barang.SATUAN, master_barang.G_TOTAL,master_barang.HARGA_JUAL')->join('kategori', 'kategori.ID_KATEGORI = master_barang.ID_KATEGORI')->orderBy('master_barang.ID_BARANG', 'DESC');
		return DataTable::of($viewdata)->add('aksi', function ($row) {
			return '<a href="/master/edit_barang?id=' . $row->ID_BARANG . '" class="edit-barang"><button class="btn btn-warning btn-sm ti-pencil-alt " type="button" onclick="edit_barang()"></button></a>';
		})->add('delete', function ($row) {
			return '<a href="/master/delete?id=' . $row->ID_BARANG . '" class="delete-barang"><button class="btn btn-danger btn-sm ti-trash " type="button" onclick="delete_barang()"></button></a>';
		})->toJson(true);
	}

	public function showBarangbyStok()
	{
		$viewdata = $this->masterbarang->table('master_barang')->select('master_barang.ID_BARANG, kategori.KATEGORI, NAMA_BARANG, STOK, master_barang.SATUAN')->join('kategori', 'kategori.ID_KATEGORI = master_barang.ID_KATEGORI')->where('master_barang.STOK >', 0)->orderBy('master_barang.NAMA_BARANG', 'DESC');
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
			$idbarang = $this->request->getVar('kode-barang-edit');
			$data = [
				'ID_BARANG' => $this->request->getVar('kode-barang-edit'),
				'ID_KATEGORI' => $this->request->getVar('kategori-barang-edit'),
				'NAMA_BARANG' => $this->request->getVar('nama-barang-edit'),
				'STOK' => $this->request->getVar('stok-barang-edit'),
				'SATUAN' => $this->request->getVar('satuan-barang-edit'),
				'HARGA_BELI_MASTER' => $this->request->getVar('harga-beli-terbaru-edit'),
				'HARGA_JUAL' => $this->request->getVar('harga-jual-rekomendasi-edit'),
				'G_TOTAL' => $this->request->getVar('stok-barang-edit') * $this->request->getVar('harga-beli-terbaru-edit'),
			];
			$this->masterbarang->update($idbarang, $data);
			$result = ['status' => 'success'];
			return json_encode($result);
		}
	}

	public function delete()
	{
		if ($this->request->isAJAX()) {
			$idbarang = $this->request->getVar('id');
			$this->masterbarang->delete($idbarang);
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

	public function updateHargaMaster()
	{
		if (!$this->request->isAJAX()) {
			return $this->response->setStatusCode(403)->setJSON([
				'status' => 'error',
				'message' => 'Akses ditolak.',
			]);
		}

		$db = \Config\Database::connect();
		$db->transBegin();

		try {
			$affectedRows = $this->masterbarang->updateHargaBeliMasterFromLatestPurchase();
			$totalModalRow = $db->table('master_barang')
				->selectSum('G_TOTAL', 'total_modal')
				->where('STOK >', 0)
				->get()
				->getRow();

			if ($db->transStatus() === false) {
				throw new \RuntimeException('Sinkronisasi harga beli gagal.');
			}

			$db->transCommit();

			return $this->response->setJSON([
				'status' => 'success',
				'affected_rows' => $affectedRows,
				'total_modal' => (float) ($totalModalRow->total_modal ?? 0),
			]);
		} catch (\Throwable $e) {
			$db->transRollback();
			log_message('error', 'Gagal memperbarui harga beli master: {message}', ['message' => $e->getMessage()]);

			return $this->response->setStatusCode(500)->setJSON([
				'status' => 'error',
				'message' => 'Terjadi kesalahan saat memperbarui harga beli master.',
			]);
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
				->select('ID_SUPP, NAMA, ALAMAT, NO_HP')
				->orderBy('ID_SUPP', 'DESC');

			return DataTable::of($builder)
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
