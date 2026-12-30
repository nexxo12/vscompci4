<?php

use App\Models\SuratJalan;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Database;

class SuratJalanExportTest extends CIUnitTestCase
{
    public function testExportIncludesAllServiceRowsInProsesOnly(): void
    {
        $db = Database::connect('tests', false);
        $table = $db->prefixTable('surat_jalan');
        $db->query("CREATE TABLE {$table} (ID_SURAT INTEGER PRIMARY KEY, SURAT_TYPE TEXT, SURAT_NOMOR TEXT, SURAT_TANGGAL TEXT, SURAT_KEPADA TEXT, SURAT_BARANG TEXT, SURAT_KERUSAKAN TEXT, SURAT_STATUS TEXT, SURAT_TGL_TERIMA TEXT)");

        for ($i = 1; $i <= 12; $i++) {
            $db->table('surat_jalan')->insert([
                'ID_SURAT' => $i,
                'SURAT_TYPE' => 'Service',
                'SURAT_NOMOR' => 'SJ-' . $i,
                'SURAT_TANGGAL' => '2026-01-01',
                'SURAT_STATUS' => 'Proses',
            ]);
        }
        foreach (['Selesai', 'Reject', 'Potong Nota'] as $index => $status) {
            $db->table('surat_jalan')->insert([
                'ID_SURAT' => 13 + $index,
                'SURAT_TYPE' => 'Service',
                'SURAT_STATUS' => $status,
            ]);
        }
        $db->table('surat_jalan')->insert([
            'ID_SURAT' => 16,
            'SURAT_TYPE' => 'kirim',
            'SURAT_STATUS' => 'Proses',
        ]);

        $rows = (new SuratJalan($db))->exportServiceProses();

        $this->assertCount(12, $rows);
        $this->assertSame('SJ-12', $rows[0]['SURAT_NOMOR']);
        $this->assertSame('SJ-1', $rows[11]['SURAT_NOMOR']);
        $this->assertSame([
            'SURAT_NOMOR', 'SURAT_TANGGAL', 'SURAT_KEPADA', 'SURAT_BARANG',
            'SURAT_KERUSAKAN', 'SURAT_STATUS', 'SURAT_TGL_TERIMA',
        ], array_keys($rows[0]));
        $db->close();
    }

    public function testExportReturnsEmptyListWhenNoRowsMatch(): void
    {
        $db = Database::connect('tests', false);
        $table = $db->prefixTable('surat_jalan');
        $db->query("CREATE TABLE {$table} (ID_SURAT INTEGER PRIMARY KEY, SURAT_TYPE TEXT, SURAT_NOMOR TEXT, SURAT_TANGGAL TEXT, SURAT_KEPADA TEXT, SURAT_BARANG TEXT, SURAT_KERUSAKAN TEXT, SURAT_STATUS TEXT, SURAT_TGL_TERIMA TEXT)");
        $db->table('surat_jalan')->insert(['SURAT_TYPE' => 'Service', 'SURAT_STATUS' => 'Selesai']);

        $this->assertSame([], (new SuratJalan($db))->exportServiceProses());
        $db->close();
    }
}
