<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Database;

final class KatalogWebsiteSaveTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testSuperCanSaveStandaloneDraftWithoutChangingInventory(): void
    {
        $db = Database::connect();
        $categories = $db->prefixTable('katalog_kategori');
        $products = $db->prefixTable('katalog_produk');
        $log = $db->prefixTable('activity_log');
        $db->query("CREATE TABLE {$categories} (id INTEGER PRIMARY KEY, nama TEXT, aktif INTEGER)");
        $db->query("CREATE TABLE {$products} (id INTEGER PRIMARY KEY AUTOINCREMENT, id_barang TEXT, id_kategori INTEGER, nama_tampil TEXT, deskripsi TEXT, kondisi TEXT, harga_tampil DECIMAL, ketersediaan_manual TEXT, foto_path TEXT, status TEXT, created_at TEXT, updated_at TEXT)");
        $db->query("CREATE TABLE {$log} (ID_LOG INTEGER PRIMARY KEY AUTOINCREMENT, WAKTU_LOG TEXT, ID_LOGIN INTEGER, USERNAME TEXT, LEVEL TEXT, MODUL TEXT, AKSI TEXT, REF_ID TEXT, DESKRIPSI TEXT, DATA_LAMA TEXT, DATA_BARU TEXT, IP_ADDRESS TEXT)");
        $db->table('katalog_kategori')->insert(['id' => 1, 'nama' => 'PC Rakitan', 'aktif' => 1]);
        $security = service('security');
        $input = [
            $security->getTokenName() => $security->getHash(),
            'id_barang' => '',
            'id_kategori' => '1',
            'nama_tampil' => 'Paket Tes',
            'deskripsi' => 'Spesifikasi tes',
            'kondisi' => 'Baru',
            'harga_tampil' => '5000000',
            'ketersediaan_manual' => 'konfirmasi',
            'status' => 'draft',
        ];

        $result = $this->withSession(['isLoggedIn' => true, 'LEVEL' => 'super'])
            ->post('katalog-website/simpan', $input);

        $result->assertRedirectTo('/katalog-website');
        $row = $db->table('katalog_produk')->where('nama_tampil', 'Paket Tes')->get()->getRowArray();
        $this->assertNotNull($row);
        $this->assertNull($row['id_barang']);
        $this->assertSame('draft', $row['status']);
        $this->assertSame('konfirmasi', $row['ketersediaan_manual']);

        $security = service('security');
        $result = $this->withSession(['isLoggedIn' => true, 'LEVEL' => 'super'])
            ->post('katalog-website/kategori/1', [
                $security->getTokenName() => $security->getHash(),
                'nama' => 'PC Rakitan',
                'aktif' => '0',
            ]);
        $result->assertRedirectTo('/katalog-website');
        $category = $db->table('katalog_kategori')->where('id', 1)->get()->getRowArray();
        $this->assertSame(0, (int) $category['aktif']);
    }

    public function testAjaxCreateReturnsNewCsrfTokenForSuccessAndValidationFailure(): void
    {
        $db = Database::connect();
        $db->transBegin();
        try {
            $categories = $db->prefixTable('katalog_kategori');
            $products = $db->prefixTable('katalog_produk');
            $log = $db->prefixTable('activity_log');
            $db->query("CREATE TABLE IF NOT EXISTS {$categories} (id INTEGER PRIMARY KEY, nama TEXT, aktif INTEGER)");
            $db->query("CREATE TABLE IF NOT EXISTS {$products} (id INTEGER PRIMARY KEY AUTOINCREMENT, id_barang TEXT, id_kategori INTEGER, nama_tampil TEXT, deskripsi TEXT, kondisi TEXT, harga_tampil DECIMAL, ketersediaan_manual TEXT, foto_path TEXT, status TEXT, created_at TEXT, updated_at TEXT)");
            $db->query("CREATE TABLE IF NOT EXISTS {$log} (ID_LOG INTEGER PRIMARY KEY AUTOINCREMENT, WAKTU_LOG TEXT, ID_LOGIN INTEGER, USERNAME TEXT, LEVEL TEXT, MODUL TEXT, AKSI TEXT, REF_ID TEXT, DESKRIPSI TEXT, DATA_LAMA TEXT, DATA_BARU TEXT, IP_ADDRESS TEXT)");
            $db->table('katalog_produk')->emptyTable();
            $db->table('katalog_kategori')->emptyTable();
            $db->table('katalog_kategori')->insert(['id' => 1, 'nama' => 'PC', 'aktif' => 1]);
            $security = service('security');
            $tokenName = $security->getTokenName();
            $input = [
                $tokenName => $security->getHash(),
                'id_barang' => '',
                'id_kategori' => '1',
                'nama_tampil' => 'Produk AJAX',
                'deskripsi' => 'Spesifikasi tes',
                'kondisi' => 'Baru',
                'harga_tampil' => '5000000',
                'ketersediaan_manual' => 'konfirmasi',
                'status' => 'draft',
            ];
            $this->withSession(['isLoggedIn' => true, 'LEVEL' => 'super'])
                ->withHeaders(['X-Requested-With' => 'XMLHttpRequest']);

            $result = $this->post('katalog-website/simpan', $input);
            $this->assertSame(200, $result->response()->getStatusCode());
            $success = json_decode($result->response()->getBody(), true);
            $this->assertTrue($success['success']);
            $this->assertNotSame($input[$tokenName], $success['csrfHash']);
            $this->assertSame(1, $db->table('katalog_produk')->countAllResults());

            $input[$tokenName] = $success['csrfHash'];
            $input['nama_tampil'] = '';
            $result = $this->post('katalog-website/simpan', $input);
            $this->assertSame(422, $result->response()->getStatusCode());
            $invalid = json_decode($result->response()->getBody(), true);
            $this->assertFalse($invalid['success']);
            $this->assertNotSame($input[$tokenName], $invalid['csrfHash']);
            $this->assertSame(1, $db->table('katalog_produk')->countAllResults());

            $input[$tokenName] = $invalid['csrfHash'];
            $input['nama_tampil'] = 'Produk kedua';
            $result = $this->post('katalog-website/simpan', $input);
            $this->assertSame(200, $result->response()->getStatusCode());
            $second = json_decode($result->response()->getBody(), true);
            $this->assertTrue($second['success']);
            $this->assertSame(2, $db->table('katalog_produk')->countAllResults());

            $db->query("CREATE TRIGGER reject_product_insert BEFORE INSERT ON {$products} BEGIN SELECT RAISE(FAIL, 'test failure'); END");
            $input[$tokenName] = $second['csrfHash'];
            $input['nama_tampil'] = 'Produk gagal';
            $result = $this->post('katalog-website/simpan', $input);
            $this->assertSame(500, $result->response()->getStatusCode());
            $failed = json_decode($result->response()->getBody(), true);
            $this->assertFalse($failed['success']);
            $this->assertNotSame($input[$tokenName], $failed['csrfHash']);
            $this->assertSame(2, $db->table('katalog_produk')->countAllResults());
        } finally {
            $db->transRollback();
        }
    }

    public function testAjaxCategoryCreationUpdatesTokensAndPreservesNormalEditing(): void
    {
        $db = Database::connect();
        $db->transBegin();
        try {
            $categories = $db->prefixTable('katalog_kategori');
            $db->query("CREATE TABLE IF NOT EXISTS {$categories} (id INTEGER PRIMARY KEY AUTOINCREMENT, nama TEXT, aktif INTEGER)");
            $db->table('katalog_kategori')->emptyTable();
            $db->table('katalog_kategori')->insert(['id' => 1, 'nama' => 'Monitor', 'aktif' => 1]);
            $security = service('security');
            $tokenName = $security->getTokenName();
            $input = [$tokenName => $security->getHash(), 'nama' => '  Keyboard  ', 'aktif' => '1'];
            $this->withSession(['isLoggedIn' => true, 'LEVEL' => 'super'])
                ->withHeaders(['X-Requested-With' => 'XMLHttpRequest']);

            $result = $this->post('katalog-website/kategori', $input);
            $this->assertSame(200, $result->response()->getStatusCode());
            $created = json_decode($result->response()->getBody(), true);
            $this->assertTrue($created['success']);
            $this->assertSame('Keyboard', $created['category']['nama']);
            $this->assertSame(1, $created['category']['aktif']);
            $this->assertNotSame($input[$tokenName], $created['csrfHash']);
            $this->assertSame('Keyboard', $db->table('katalog_kategori')->where('id', $created['category']['id'])->get()->getRowArray()['nama']);

            $input[$tokenName] = $created['csrfHash'];
            $result = $this->post('katalog-website/kategori', $input);
            $this->assertSame(409, $result->response()->getStatusCode());
            $duplicate = json_decode($result->response()->getBody(), true);
            $this->assertFalse($duplicate['success']);
            $this->assertNotSame($input[$tokenName], $duplicate['csrfHash']);
            $this->assertSame(2, $db->table('katalog_kategori')->countAllResults());

            $input[$tokenName] = $duplicate['csrfHash'];
            $input['nama'] = '   ';
            $result = $this->post('katalog-website/kategori', $input);
            $this->assertSame(422, $result->response()->getStatusCode());
            $invalid = json_decode($result->response()->getBody(), true);
            $this->assertFalse($invalid['success']);
            $this->assertNotSame($input[$tokenName], $invalid['csrfHash']);

            $edit = [$tokenName => $invalid['csrfHash'], 'nama' => 'Monitor', 'aktif' => '0'];
            $result = $this->post('katalog-website/kategori/' . $created['category']['id'], $edit);
            $this->assertSame(409, $result->response()->getStatusCode());
            $duplicateEdit = json_decode($result->response()->getBody(), true);
            $this->assertFalse($duplicateEdit['success']);
            $this->assertNotSame($edit[$tokenName], $duplicateEdit['csrfHash']);
            $this->assertSame('Keyboard', $db->table('katalog_kategori')->where('id', $created['category']['id'])->get()->getRowArray()['nama']);

            $edit[$tokenName] = $duplicateEdit['csrfHash'];
            $edit['nama'] = '  Keyboard baru  ';
            $result = $this->post('katalog-website/kategori/' . $created['category']['id'], $edit);
            $this->assertSame(200, $result->response()->getStatusCode());
            $savedEdit = json_decode($result->response()->getBody(), true);
            $this->assertTrue($savedEdit['success']);
            $this->assertSame($created['category']['id'], $savedEdit['category']['id']);
            $this->assertSame('Keyboard baru', $savedEdit['category']['nama']);
            $this->assertSame(0, $savedEdit['category']['aktif']);
            $this->assertNotSame($edit[$tokenName], $savedEdit['csrfHash']);
            $this->assertSame('Keyboard baru', $db->table('katalog_kategori')->where('id', $created['category']['id'])->get()->getRowArray()['nama']);

            $edit[$tokenName] = $savedEdit['csrfHash'];
            $result = $this->post('katalog-website/kategori/999', $edit);
            $this->assertSame(404, $result->response()->getStatusCode());
            $missing = json_decode($result->response()->getBody(), true);
            $this->assertFalse($missing['success']);
            $this->assertNotSame($edit[$tokenName], $missing['csrfHash']);

            $this->withHeaders([]);
            $result = $this->post('katalog-website/kategori/' . $created['category']['id'], [
                $tokenName => $missing['csrfHash'],
                'nama' => 'Keyboard edit',
                'aktif' => '0',
            ]);
            $result->assertRedirectTo('/katalog-website');
            $updated = $db->table('katalog_kategori')->where('id', $created['category']['id'])->get()->getRowArray();
            $this->assertSame('Keyboard edit', $updated['nama']);
            $this->assertSame(0, (int) $updated['aktif']);

            $db->query("CREATE TRIGGER reject_category_insert BEFORE INSERT ON {$categories} BEGIN SELECT RAISE(FAIL, 'test failure'); END");
            $input = [$tokenName => $security->getHash(), 'nama' => 'Kategori gagal', 'aktif' => '1'];
            $result = $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
                ->post('katalog-website/kategori', $input);
            $this->assertSame(500, $result->response()->getStatusCode());
            $failed = json_decode($result->response()->getBody(), true);
            $this->assertFalse($failed['success']);
            $this->assertNotSame($input[$tokenName], $failed['csrfHash']);
            $this->assertSame(2, $db->table('katalog_kategori')->countAllResults());
        } finally {
            $db->transRollback();
        }
    }
}
