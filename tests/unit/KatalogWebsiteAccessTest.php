<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

final class KatalogWebsiteAccessTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    public function testGuestCannotAccessCatalogAdministration(): void
    {
        $result = $this->get('katalog-website');
        $result->assertRedirectTo('/login');
    }

    public function testCashierCannotAccessCatalogAdministration(): void
    {
        $result = $this->withSession(['isLoggedIn' => true, 'LEVEL' => 'kasir'])
            ->get('katalog-website/baru');
        $result->assertRedirectTo('/');
    }

    public function testSaveRequiresCsrfToken(): void
    {
        $this->expectException(\CodeIgniter\Security\Exceptions\SecurityException::class);
        $this->withSession(['isLoggedIn' => true, 'LEVEL' => 'super'])
            ->post('katalog-website/simpan', []);
    }

    public function testCatalogStatusFilterDoesNotUsePreloaderId(): void
    {
        $html = view('katalog_website/index', [
            'tittle' => 'Katalog Website',
            'products' => [],
            'categories' => [],
            'keyword' => 'PC',
            'status' => 'terbit',
        ]);

        $this->assertStringContainsString('<label for="filter-status">', $html);
        $this->assertStringContainsString('<select id="filter-status" name="status"', $html);
        $this->assertStringContainsString('<option value="terbit" selected>', $html);
        $this->assertStringContainsString('<div id="preloader"><div id="status"><div class="spinner"></div></div></div>', $html);
        $this->assertSame(1, substr_count($html, 'id="status"'));
    }

    public function testProductPublicationStatusDoesNotUsePreloaderId(): void
    {
        $html = view('katalog_website/form', [
            'tittle' => 'Form Katalog Website',
            'product' => ['id' => 1, 'status' => 'nonaktif'],
            'categories' => [],
            'items' => [],
        ]);

        $this->assertStringContainsString('<label for="status-publikasi">', $html);
        $this->assertStringContainsString('id="status-publikasi" name="status"', $html);
        $this->assertStringContainsString('<option value="nonaktif" selected>', $html);
        $this->assertStringContainsString('<div id="preloader"><div id="status"><div class="spinner"></div></div></div>', $html);
        $this->assertSame(1, substr_count($html, 'id="status"'));
    }

    public function testProductSourceIsSearchableAndKeepsSelectedItem(): void
    {
        $html = view('katalog_website/form', [
            'tittle' => 'Form Katalog Website',
            'product' => ['id' => 1, 'id_barang' => 'BRG-1'],
            'categories' => [],
            'items' => [
                ['ID_BARANG' => 'BRG-1', 'NAMA_BARANG' => 'Monitor', 'STOK' => 4, 'HARGA_JUAL' => 500000],
            ],
        ]);

        $this->assertStringContainsString('<select class="form-control select2" id="id_barang" name="id_barang">', $html);
        $this->assertStringContainsString('<option value="">Produk / paket mandiri</option>', $html);
        $this->assertStringContainsString('<option value="BRG-1" selected>BRG-1 - Monitor | Stok: 4 | Harga master: 500000</option>', $html);
    }
}
