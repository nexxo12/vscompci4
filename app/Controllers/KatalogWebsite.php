<?php

namespace App\Controllers;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Database\Exceptions\DatabaseException;
use Config\Database;

class KatalogWebsite extends BaseController
{
    public function index()
    {
        if (!$this->isSuper()) {
            return redirect()->to('/')->with('warning', 'Anda tidak memiliki akses ke katalog website.');
        }

        $keyword = $this->request->getGet('q');
        $status = $this->request->getGet('status');
        $keyword = is_string($keyword) ? trim($keyword) : '';
        $status = is_string($status) ? $status : '';
        $db = Database::connect();
        $query = $db->table('katalog_produk p')
            ->select('p.id, p.id_kategori, p.nama_tampil, p.status, p.harga_tampil, k.nama AS kategori')
            ->join('katalog_kategori k', 'k.id = p.id_kategori');
        if ($keyword !== '') {
            $query->like('p.nama_tampil', $keyword);
        }
        if (in_array($status, ['draft', 'terbit', 'nonaktif'], true)) {
            $query->where('p.status', $status);
        }

        return view('katalog_website/index', [
            'tittle' => 'Katalog Website - VSKomputer',
            'products' => $query->orderBy('p.id', 'DESC')->get()->getResultArray(),
            'categories' => $db->table('katalog_kategori')->orderBy('nama')->get()->getResultArray(),
            'keyword' => $keyword,
            'status' => $status,
        ]);
    }

    public function form($id = null)
    {
        if (!$this->isSuper()) {
            return redirect()->to('/')->with('warning', 'Anda tidak memiliki akses ke katalog website.');
        }

        $db = Database::connect();
        $product = null;
        if ($id !== null) {
            $product = $db->table('katalog_produk')->where('id', $id)->get()->getRowArray();
            if ($product === null) {
                throw PageNotFoundException::forPageNotFound();
            }
        }

        return view('katalog_website/form', [
            'tittle' => 'Form Katalog Website - VSKomputer',
            'product' => $product,
            'categories' => $db->table('katalog_kategori')->where('aktif', 1)->orderBy('nama')->get()->getResultArray(),
            'items' => $db->table('master_barang')->select('ID_BARANG, NAMA_BARANG, STOK, HARGA_JUAL')
                ->where('NOT ' . barang_aset_murni_condition('master_barang'), null, false)
                ->orderBy('NAMA_BARANG')->get()->getResultArray(),
        ]);
    }

    public function save($id = null)
    {
        $ajaxCreate = $id === null && $this->request->isAJAX();
        if (!$this->isSuper()) {
            if ($ajaxCreate) {
                return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Sesi berakhir atau akses ditolak. Muat ulang halaman.']);
            }
            return redirect()->to('/')->with('warning', 'Anda tidak memiliki akses ke katalog website.');
        }
        if (
            strtolower($this->request->getMethod()) !== 'post'
            || !preg_match('~(?:^|/)katalog-website/simpan(?:/[0-9]+)?/?$~D', $this->request->getUri()->getPath())
        ) {
            return $this->response->setStatusCode(405)->setBody('Metode tidak diizinkan.');
        }

        $db = Database::connect();
        $existing = null;
        if ($id !== null) {
            $existing = $db->table('katalog_produk')->where('id', $id)->get()->getRowArray();
            if ($existing === null) {
                throw PageNotFoundException::forPageNotFound();
            }
        }

        $values = [];
        foreach (['id_barang', 'id_kategori', 'nama_tampil', 'deskripsi', 'kondisi', 'harga_tampil', 'ketersediaan_manual', 'status'] as $field) {
            $value = $this->request->getPost($field);
            $values[$field] = is_string($value) ? trim($value) : '';
        }

        $valid = $values['nama_tampil'] !== '' && mb_strlen($values['nama_tampil']) <= 150
            && $values['deskripsi'] !== '' && mb_strlen($values['deskripsi']) <= 5000
            && in_array($values['kondisi'], ['Baru', 'Second'], true)
            && in_array($values['status'], ['draft', 'terbit', 'nonaktif'], true)
            && preg_match('/^\d{1,13}(\.\d{1,2})?$/D', $values['harga_tampil'])
            && (float) $values['harga_tampil'] > 0
            && ctype_digit($values['id_kategori'])
            && $db->table('katalog_kategori')->where('id', $values['id_kategori'])->where('aktif', 1)->countAllResults() === 1;
        if ($values['id_barang'] !== '') {
            $valid = $valid && mb_strlen($values['id_barang']) <= 100
                && $db->table('master_barang')->where('ID_BARANG', $values['id_barang'])
                ->where('NOT ' . barang_aset_murni_condition('master_barang'), null, false)
                ->countAllResults() === 1;
            $values['ketersediaan_manual'] = null;
        } else {
            $values['id_barang'] = null;
            $valid = $valid && in_array($values['ketersediaan_manual'], ['tersedia', 'habis', 'konfirmasi'], true);
        }
        if (!$valid) {
            return $this->saveError('Data tidak valid. Periksa nama, spesifikasi, harga, kategori, sumber barang, dan status.', $ajaxCreate, 422);
        }

        $image = $this->request->getFile('foto');
        $newFile = null;
        if ($image && $image->getError() !== UPLOAD_ERR_NO_FILE) {
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (
                !$image->isValid() || $image->getSize() > 2 * 1024 * 1024
                || !isset($allowed[$image->getMimeType()]) || getimagesize($image->getTempName()) === false
            ) {
                return $this->saveError('Foto harus berupa JPEG, PNG, atau WebP dengan ukuran maksimal 2 MB.', $ajaxCreate, 422);
            }
            $directory = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'katalog';
            if (!is_dir($directory) && !mkdir($directory, 0750, true) && !is_dir($directory)) {
                log_message('error', 'Direktori foto katalog tidak dapat dibuat.');
                return $this->saveError('Foto tidak dapat disimpan. Hubungi administrator.', $ajaxCreate, 500);
            }
            $newFile = bin2hex(random_bytes(16)) . '.' . $allowed[$image->getMimeType()];
            if (!$image->move($directory, $newFile)) {
                log_message('error', 'Foto katalog gagal dipindahkan: ' . $image->getErrorString());
                return $this->saveError('Foto tidak dapat disimpan. Hubungi administrator.', $ajaxCreate, 500);
            }
            $values['foto_path'] = $newFile;
        }

        $values['updated_at'] = date('Y-m-d H:i:s');
        $saved = false;
        $cleanupFailed = false;
        try {
            if ($existing === null) {
                $values['created_at'] = $values['updated_at'];
                $saved = $db->table('katalog_produk')->insert($values);
                $productId = $saved ? $db->insertID() : null;
            } else {
                $saved = $db->table('katalog_produk')->where('id', $id)->update($values);
                $productId = $id;
            }
        } catch (DatabaseException $exception) {
            if (!$ajaxCreate) {
                throw $exception;
            }
            log_message('error', 'Gagal menyimpan katalog website: ' . $exception->getMessage());
        } finally {
            if (!$saved && $newFile !== null) {
                $cleanupFailed = !$this->deleteCatalogPhoto($newFile);
            }
        }
        if (!$saved) {
            log_message('error', 'Gagal menyimpan katalog website: ' . json_encode($db->error()));
            $message = 'Produk gagal disimpan. Hubungi administrator.';
            if ($cleanupFailed) {
                $message .= ' Foto baru juga gagal dihapus.';
            }
            return $this->saveError($message, $ajaxCreate, 500);
        }

        $oldFile = $existing['foto_path'] ?? null;
        if (
            $newFile !== null && is_string($oldFile) && $oldFile !== '' && $oldFile !== $newFile
            && $db->table('katalog_produk')->where('foto_path', $oldFile)->countAllResults() === 0
            && !$this->deleteCatalogPhoto($oldFile)
        ) {
            session()->setFlashdata('warning', 'Produk berhasil disimpan, tetapi foto lama gagal dihapus. Hubungi administrator.');
        }

        log_aktivitas('katalog_website', $existing === null ? 'CREATE' : 'UPDATE', (string) $productId, 'Menyimpan produk katalog website', null, ['nama_tampil' => $values['nama_tampil'], 'status' => $values['status']]);
        if ($ajaxCreate) {
            return $this->response->setJSON(['success' => true, 'message' => 'Produk katalog berhasil disimpan.', 'csrfHash' => csrf_hash()]);
        }
        return redirect()->to('/katalog-website')->with('success', 'Produk katalog berhasil disimpan.');
    }

    public function saveCategory($id = null)
    {
        $ajax = $this->request->isAJAX();
        if (!$this->isSuper()) {
            if ($ajax) {
                return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Sesi berakhir atau akses ditolak. Muat ulang halaman.']);
            }
            return redirect()->to('/')->with('warning', 'Anda tidak memiliki akses ke katalog website.');
        }
        if (
            strtolower($this->request->getMethod()) !== 'post'
            || !preg_match('~(?:^|/)katalog-website/kategori(?:/[0-9]+)?/?$~D', $this->request->getUri()->getPath())
        ) {
            return $this->response->setStatusCode(405)->setBody('Metode tidak diizinkan.');
        }

        $name = $this->request->getPost('nama');
        $active = $this->request->getPost('aktif');
        $name = is_string($name) ? trim($name) : '';
        if ($name === '' || mb_strlen($name) > 80 || !in_array($active, ['0', '1'], true)) {
            return $this->categorySaveError('Nama atau status kategori tidak valid.', $ajax, 422);
        }
        $db = Database::connect();
        $builder = $db->table('katalog_kategori');
        if ($id !== null && $db->table('katalog_kategori')->where('id', $id)->countAllResults() !== 1) {
            if ($ajax) {
                return $this->categorySaveError('Kategori tidak ditemukan. Muat ulang halaman.', true, 404);
            }
            throw PageNotFoundException::forPageNotFound();
        }
        $duplicate = $db->table('katalog_kategori')->where('nama', $name);
        if ($id !== null) {
            $duplicate->where('id !=', $id);
        }
        if ($duplicate->countAllResults() > 0) {
            return $this->categorySaveError('Nama kategori sudah digunakan.', $ajax, 409);
        }
        $data = ['nama' => $name, 'aktif' => (int) $active];
        try {
            $saved = $id === null ? $builder->insert($data) : $builder->where('id', $id)->update($data);
        } catch (DatabaseException $exception) {
            if (!$ajax) {
                throw $exception;
            }
            log_message('error', 'Gagal menyimpan kategori katalog: ' . $exception->getMessage());
            return $this->categorySaveError('Kategori gagal disimpan. Hubungi administrator.', true, 500);
        }
        if (!$saved) {
            log_message('error', 'Gagal menyimpan kategori katalog: ' . json_encode($db->error()));
            return $this->categorySaveError('Kategori gagal disimpan. Hubungi administrator.', $ajax, 500);
        }
        $categoryId = $id ?? $db->insertID();
        log_aktivitas('katalog_website', $id === null ? 'CREATE' : 'UPDATE', (string) $categoryId, 'Menyimpan kategori katalog', null, $data);
        if ($ajax) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Kategori katalog berhasil disimpan.',
                'csrfHash' => csrf_hash(),
                'category' => ['id' => (int) $categoryId, 'nama' => $name, 'aktif' => (int) $active],
            ]);
        }
        return redirect()->to('/katalog-website')->with('success', 'Kategori katalog berhasil disimpan.');
    }

    private function categorySaveError(string $message, bool $ajax, int $status)
    {
        if ($ajax) {
            return $this->saveError($message, true, $status);
        }
        return redirect()->to('/katalog-website')->with('error', $message);
    }

    private function saveError(string $message, bool $ajaxCreate, int $status)
    {
        if ($ajaxCreate) {
            return $this->response->setStatusCode($status)->setJSON(['success' => false, 'message' => $message, 'csrfHash' => csrf_hash()]);
        }
        return redirect()->back()->withInput()->with('error', $message);
    }

    private function deleteCatalogPhoto(string $filename): bool
    {
        if (!preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $filename)) {
            log_message('error', 'Nama file foto katalog tidak valid untuk dihapus: ' . $filename);
            return false;
        }

        $path = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'katalog' . DIRECTORY_SEPARATOR . $filename;
        if (!file_exists($path) && !is_link($path)) {
            return true;
        }
        if (!@unlink($path)) {
            log_message('error', 'Foto katalog gagal dihapus: ' . $filename);
            return false;
        }
        return true;
    }

    private function isSuper(): bool
    {
        return session()->get('isLoggedIn') && strtolower(trim((string) session()->get('LEVEL'))) === 'super';
    }
}
