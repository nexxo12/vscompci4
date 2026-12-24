<?php

namespace App\Controllers;

use CodeIgniter\Database\BaseConnection;

class UserManagement extends BaseController
{
    public function detail()
    {
        $user = \Config\Database::connect()
            ->table('login')
            ->select('ID_LOGIN, USERNAME, NAMA_LOGIN, ALAMAT_LOGIN, LEVEL')
            ->where('ID_LOGIN', session()->get('ID_LOGIN'))
            ->get()
            ->getRowArray();

        if ($user === null) {
            session()->setFlashdata('error', 'Data akun yang sedang login tidak ditemukan.');
            return redirect()->to('/login');
        }

        return view('user/detail', [
            'tittle' => 'Detail User - VSKomputer',
            'user' => $user,
        ]);
    }

    public function setting()
    {
        if (!$this->isSuper()) {
            return $this->denyAccess();
        }

        $users = \Config\Database::connect()
            ->table('login')
            ->select('ID_LOGIN, USERNAME, NAMA_LOGIN, ALAMAT_LOGIN, LEVEL')
            ->orderBy('ID_LOGIN', 'ASC')
            ->get()
            ->getResultArray();

        return view('user/setting', [
            'tittle' => 'Setting User - VSKomputer',
            'users' => $users,
        ]);
    }

    public function create()
    {
        if (!$this->isSuper()) {
            return $this->denyAccess();
        }

        $username = trim((string) $this->request->getPost('USERNAME'));
        $password = (string) $this->request->getPost('PASSWORD');
        $name = trim((string) $this->request->getPost('NAMA_LOGIN'));
        $address = trim((string) $this->request->getPost('ALAMAT_LOGIN'));
        $level = strtolower(trim((string) $this->request->getPost('LEVEL')));

        if (
            $username === ''
            || strlen($username) > 20
            || $password === ''
            || $name === ''
            || strlen($name) > 50
            || $address === ''
            || strlen($address) > 100
            || !in_array($level, ['super', 'kasir'], true)
        ) {
            session()->setFlashdata('error', 'Data user tidak valid. Periksa kembali seluruh isian.');
            return redirect()->to('/user/setting')->withInput();
        }

        $db = \Config\Database::connect();
        if (!$db->transBegin()) {
            log_message('error', 'Transaksi gagal dimulai saat menambahkan user.');
            session()->setFlashdata('error', 'User gagal disimpan.');
            return redirect()->to('/user/setting')->withInput();
        }

        if ($db->table('login')->where('USERNAME', $username)->countAllResults() > 0) {
            $db->transRollback();
            session()->setFlashdata('error', 'Username sudah digunakan.');
            return redirect()->to('/user/setting')->withInput();
        }

        $nextLoginId = $this->nextLoginId($db);
        if ($nextLoginId < 1 || $nextLoginId > 2147483647) {
            $db->transRollback();
            log_message('error', 'ID_LOGIN berikutnya berada di luar rentang kolom int.');
            session()->setFlashdata('error', 'User gagal disimpan karena nomor ID sudah mencapai batas.');
            return redirect()->to('/user/setting')->withInput();
        }

        $saved = $db->table('login')->insert([
            'ID_LOGIN' => $nextLoginId,
            'USERNAME' => $username,
            'PASSWORD' => sha1($password),
            'NAMA_LOGIN' => $name,
            'ALAMAT_LOGIN' => $address,
            'LEVEL' => $level,
        ]);

        if (!$saved || $db->transStatus() === false) {
            $db->transRollback();
            log_message('error', 'Gagal menambahkan user baru: ' . json_encode($db->error()));
            session()->setFlashdata('error', 'User gagal disimpan.');
            return redirect()->to('/user/setting')->withInput();
        }

        if (!$db->transCommit()) {
            log_message('error', 'Gagal mengonfirmasi penambahan user dengan ID ' . $nextLoginId . ': ' . json_encode($db->error()));
            session()->setFlashdata('error', 'User gagal disimpan.');
            return redirect()->to('/user/setting')->withInput();
        }

        log_aktivitas('user', 'CREATE', (string) $nextLoginId, 'Menambahkan user', null, [
            'ID_LOGIN' => $nextLoginId, 'USERNAME' => $username, 'NAMA_LOGIN' => $name,
            'ALAMAT_LOGIN' => $address, 'LEVEL' => $level,
        ]);
        session()->setFlashdata('success', 'User berhasil ditambahkan.');
        return redirect()->to('/user/setting');
    }

    public function delete()
    {
        if (!$this->isSuper()) {
            return $this->denyAccess();
        }

        $id = filter_var($this->request->getPost('ID_LOGIN'), FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            session()->setFlashdata('error', 'ID user tidak valid.');
            return redirect()->to('/user/setting');
        }

        if ($id === (int) session()->get('ID_LOGIN')) {
            session()->setFlashdata('error', 'Akun yang sedang digunakan tidak dapat dihapus.');
            return redirect()->to('/user/setting');
        }

        $db = \Config\Database::connect();
        $oldData = $db->table('login')
            ->select('ID_LOGIN, USERNAME, NAMA_LOGIN, ALAMAT_LOGIN, LEVEL')
            ->where('ID_LOGIN', $id)
            ->get()
            ->getRowArray();
        if ($oldData === null) {
            session()->setFlashdata('error', 'User tidak ditemukan.');
            return redirect()->to('/user/setting');
        }

        if (!$db->table('login')->where('ID_LOGIN', $id)->delete()) {
            log_message('error', 'Gagal menghapus user dengan ID ' . $id . ': ' . json_encode($db->error()));
            session()->setFlashdata('error', 'User gagal dihapus.');
            return redirect()->to('/user/setting');
        }

        log_aktivitas('user', 'DELETE', (string) $id, 'Menghapus user', $oldData, null);
        session()->setFlashdata('success', 'User berhasil dihapus.');
        return redirect()->to('/user/setting');
    }

    public function update()
    {
        if (!$this->isSuper()) {
            return $this->denyAccess();
        }

        $id = filter_var($this->request->getPost('ID_LOGIN'), FILTER_VALIDATE_INT);
        $username = trim((string) $this->request->getPost('USERNAME'));
        $name = trim((string) $this->request->getPost('NAMA_LOGIN'));
        $address = trim((string) $this->request->getPost('ALAMAT_LOGIN'));
        $level = strtolower(trim((string) $this->request->getPost('LEVEL')));
        $password = (string) $this->request->getPost('PASSWORD');

        if (
            $id === false
            || $id < 1
            || $username === ''
            || strlen($username) > 20
            || strlen($name) > 50
            || strlen($address) > 100
            || !in_array($level, ['super', 'kasir'], true)
        ) {
            session()->setFlashdata('error', 'Data user tidak valid. Periksa kembali seluruh isian.');
            return redirect()->to('/user/setting');
        }

        $db = \Config\Database::connect();
        $oldData = $db->table('login')
            ->select('ID_LOGIN, USERNAME, NAMA_LOGIN, ALAMAT_LOGIN, LEVEL')
            ->where('ID_LOGIN', $id)
            ->get()
            ->getRowArray();
        $userExists = $db->table('login')
            ->where('ID_LOGIN', $id)
            ->countAllResults();
        if ($userExists === 0) {
            session()->setFlashdata('error', 'User tidak ditemukan.');
            return redirect()->to('/user/setting');
        }

        $duplicateUsername = $db->table('login')
            ->where('USERNAME', $username)
            ->where('ID_LOGIN !=', $id)
            ->countAllResults();
        if ($duplicateUsername > 0) {
            session()->setFlashdata('error', 'Username sudah digunakan oleh user lain.');
            return redirect()->to('/user/setting');
        }

        $data = [
            'USERNAME' => $username,
            'NAMA_LOGIN' => $name,
            'ALAMAT_LOGIN' => $address,
            'LEVEL' => $level,
        ];
        if ($password !== '') {
            $data['PASSWORD'] = sha1($password);
        }

        if (!$db->table('login')->where('ID_LOGIN', $id)->update($data)) {
            log_message('error', 'Gagal memperbarui user dengan ID ' . $id . ': ' . json_encode($db->error()));
            session()->setFlashdata('error', 'Data user gagal diperbarui.');
            return redirect()->to('/user/setting');
        }

        log_aktivitas('user', 'UPDATE', (string) $id, 'Mengubah data user', $oldData, [
            'ID_LOGIN' => $id, 'USERNAME' => $username, 'NAMA_LOGIN' => $name,
            'ALAMAT_LOGIN' => $address, 'LEVEL' => $level,
        ]);
        if ($id === (int) session()->get('ID_LOGIN')) {
            session()->set([
                'USERNAME' => $username,
                'NAMA_LOGIN' => $name,
                'LEVEL' => $level,
            ]);
        }

        session()->setFlashdata('success', 'Data user berhasil diperbarui.');
        if ($id === (int) session()->get('ID_LOGIN') && $level !== 'super') {
            return redirect()->to('/');
        }

        return redirect()->to('/user/setting');
    }

    private function isSuper(): bool
    {
        return strtolower(trim((string) session()->get('LEVEL'))) === 'super';
    }

    private function nextLoginId(BaseConnection $db): int
    {
        $lastUser = $db->query(
            'SELECT ID_LOGIN FROM login ORDER BY ID_LOGIN DESC LIMIT 1 FOR UPDATE'
        )->getRowArray();

        return (int) ($lastUser['ID_LOGIN'] ?? 0) + 1;
    }

    private function denyAccess()
    {
        session()->setFlashdata('warning', 'Anda tidak memiliki akses ke halaman tersebut.');
        return redirect()->to('/');
    }
}
