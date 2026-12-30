<?php

use App\Controllers\KatalogWebsite;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;
use Config\Services;

final class KatalogWebsitePhotoTest extends CIUnitTestCase
{
    private $files = [];
    private $databaseStarted = false;

    protected function setUp(): void
    {
        parent::setUp();

        $db = Database::connect();
        $db->transBegin();
        $this->databaseStarted = true;
        $categories = $db->prefixTable('katalog_kategori');
        $products = $db->prefixTable('katalog_produk');
        $db->query("CREATE TABLE IF NOT EXISTS {$categories} (id INTEGER PRIMARY KEY, nama TEXT, aktif INTEGER)");
        $db->query("CREATE TABLE IF NOT EXISTS {$products} (id INTEGER PRIMARY KEY, id_barang TEXT, id_kategori INTEGER, nama_tampil TEXT, deskripsi TEXT, kondisi TEXT, harga_tampil DECIMAL, ketersediaan_manual TEXT, foto_path TEXT, status TEXT, created_at TEXT, updated_at TEXT)");
        $db->table('katalog_produk')->emptyTable();
        $db->table('katalog_kategori')->emptyTable();
        $db->table('katalog_kategori')->insert(['id' => 1, 'nama' => 'PC', 'aktif' => 1]);
        session()->set(['isLoggedIn' => true, 'LEVEL' => 'super']);
    }

    protected function tearDown(): void
    {
        if ($this->databaseStarted) {
            Database::connect()->transRollback();
            Database::connect()->transException(false);
        }
        foreach ($this->files as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }
        parent::tearDown();
    }

    public function testReplacingPhotoDeletesOldFileAfterSaving(): void
    {
        $old = $this->createOldPhoto();
        $this->insertProduct($old);
        $this->saveProduct($this->uploadedPhoto());

        $row = Database::connect()->table('katalog_produk')->where('id', 1)->get()->getRowArray();
        $this->assertNotSame($old, $row['foto_path']);
        $this->assertFileExists($this->photoPath($row['foto_path']));
        $this->assertFileDoesNotExist($this->photoPath($old));
    }

    public function testFailedUpdateDeletesNewFileAndKeepsOldFile(): void
    {
        $old = $this->createOldPhoto();
        $this->insertProduct($old);
        $db = Database::connect();
        $products = $db->prefixTable('katalog_produk');
        $db->query("CREATE TRIGGER reject_product_update BEFORE UPDATE ON {$products} BEGIN SELECT RAISE(FAIL, 'test failure'); END");

        $this->saveProduct($this->uploadedPhoto());

        $row = $db->table('katalog_produk')->where('id', 1)->get()->getRowArray();
        $this->assertSame($old, $row['foto_path']);
        $this->assertFileExists($this->photoPath($old));
        $this->assertStringContainsString('Produk gagal disimpan', session()->getFlashdata('error'));
        $this->assertCount(3, $this->files);
        $this->assertFileDoesNotExist($this->files[2]);
    }

    public function testDatabaseExceptionAlsoDeletesNewFile(): void
    {
        $old = $this->createOldPhoto();
        $this->insertProduct($old);
        $db = Database::connect();
        $products = $db->prefixTable('katalog_produk');
        $db->query("CREATE TRIGGER reject_product_update BEFORE UPDATE ON {$products} BEGIN SELECT RAISE(FAIL, 'test failure'); END");
        $db->transException(true);

        try {
            $this->saveProduct($this->uploadedPhoto());
            $this->fail('Penyimpanan seharusnya gagal.');
        } catch (DatabaseException $exception) {
            $this->assertStringContainsString('test failure', $exception->getMessage());
        }

        $this->assertFileExists($this->photoPath($old));
        $this->assertCount(3, $this->files);
        $this->assertFileDoesNotExist($this->files[2]);
    }

    public function testEditingWithoutNewPhotoKeepsOldPhoto(): void
    {
        $old = $this->createOldPhoto();
        $this->insertProduct($old);
        $this->saveProduct(null);

        $row = Database::connect()->table('katalog_produk')->where('id', 1)->get()->getRowArray();
        $this->assertSame($old, $row['foto_path']);
        $this->assertFileExists($this->photoPath($old));
    }

    public function testReplacingSharedPhotoKeepsFileUsedByOtherProduct(): void
    {
        $old = $this->createOldPhoto();
        $this->insertProduct($old);
        $this->insertProduct($old, 2);
        $this->saveProduct($this->uploadedPhoto());

        $this->assertFileExists($this->photoPath($old));
        $row = Database::connect()->table('katalog_produk')->where('id', 2)->get()->getRowArray();
        $this->assertSame($old, $row['foto_path']);
    }

    private function photoPath(string $filename): string
    {
        return WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'katalog' . DIRECTORY_SEPARATOR . $filename;
    }

    private function createOldPhoto(): string
    {
        $directory = dirname($this->photoPath('placeholder'));
        if (!is_dir($directory)) {
            mkdir($directory, 0750, true);
        }
        $filename = bin2hex(random_bytes(16)) . '.png';
        $path = $this->photoPath($filename);
        file_put_contents($path, 'old photo');
        $this->files[] = $path;
        return $filename;
    }

    private function insertProduct(string $filename, int $id = 1): void
    {
        Database::connect()->table('katalog_produk')->insert([
            'id' => $id,
            'id_kategori' => 1,
            'nama_tampil' => 'Produk Tes',
            'foto_path' => $filename,
        ]);
    }

    private function uploadedPhoto(): UploadedFile
    {
        $temp = tempnam(sys_get_temp_dir(), 'katalog-test-');
        $this->files[] = $temp;
        file_put_contents($temp, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/aWQAAAAASUVORK5CYII='));
        $file = $this->getMockBuilder(UploadedFile::class)
            ->setConstructorArgs([$temp, 'photo.png', 'image/png', filesize($temp), UPLOAD_ERR_OK])
            ->onlyMethods(['isValid', 'move'])
            ->getMock();
        $file->method('isValid')->willReturn(true);
        $file->method('move')->willReturnCallback(function ($directory, $name) use ($temp) {
            $path = $directory . DIRECTORY_SEPARATOR . $name;
            $this->files[] = $path;
            return rename($temp, $path);
        });
        return $file;
    }

    private function saveProduct(?UploadedFile $file): void
    {
        $uri = service('siteurifactory')->createFromString('http://localhost/katalog-website/simpan/1');
        $request = $this->getMockBuilder(IncomingRequest::class)
            ->setConstructorArgs([config('App'), $uri, '', new UserAgent()])
            ->onlyMethods(['getFile'])
            ->getMock();
        $request->method('getFile')->with('foto')->willReturn($file);
        $request->setMethod('post');
        $request->setGlobal('post', [
            'id_barang' => '',
            'id_kategori' => '1',
            'nama_tampil' => 'Produk Tes',
            'deskripsi' => 'Spesifikasi tes',
            'kondisi' => 'Baru',
            'harga_tampil' => '5000000',
            'ketersediaan_manual' => 'konfirmasi',
            'status' => 'draft',
        ]);
        Services::injectMock('request', $request);
        $controller = new KatalogWebsite();
        $controller->initController($request, service('response'), service('logger'));
        $controller->save(1);
    }
}
