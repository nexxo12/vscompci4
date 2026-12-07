<?php

namespace App\Models;

use CodeIgniter\Model;

class NeracaModel extends Model
{
    protected $table            = 'neraca';
    protected $primaryKey       = 'id_neraca';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'periode_label',
        'tanggal_cutoff',
        'kas_tunai',
        'kas_bank',
        'kas_marketplace',
        'piutang_usaha',
        'persediaan_barang',
        'biaya_dibayar_dimuka',
        'aset_tetap',
        'akumulasi_penyusutan',
        'utang_usaha',
        'utang_pajak',
        'utang_biaya_operasional',
        'modal_disetor',
        'laba_ditahan',
        'laba_tahun_berjalan',
        'total_aset',
        'total_liabilitas_ekuitas',
        'catatan',
        'status_laporan',
    ];

    /**
     * Menarik data otomatis dari tabel transaksi & master per tanggal cut-off
     */
    public function hitungPosisiOtomatis(string $tanggalCutoff): array
    {
        $db            = \Config\Database::connect();
        $tahunBerjalan = date('Y', strtotime($tanggalCutoff));
        $tabelBarang   = 'master_barang'; // Sesuaikan jika nama tabel master barang Anda berbeda

        // === DIPERBARUI: Daftar KATEGORI_KAS non-beban pada tabel buku_kas ===
        $kategoriNonBeban = [
            '',
            'Aktivitas Pendanaan',
            'Persediaan Barang Dagang',
            'Pendapatan Usaha',
            'Aktiva Tetap (ASET)',
        ];
        // === AKHIR PERUBAHAN ===

        // 1. PERSEDIAAN BARANG DAGANG (dari Master Barang: STOK * HARGA_BELI_MASTER)
        $rowPersediaan = $db->table($tabelBarang)
            ->select('COALESCE(SUM(COALESCE(STOK, 0) * COALESCE(HARGA_BELI_MASTER, 0)), 0) AS total_persediaan', false)
            ->where('STOK >', 0)
            ->get()
            ->getRowArray();
        $persediaan = (float) ($rowPersediaan['total_persediaan'] ?? 0);

        // 2. PIUTANG USAHA (dari inv_penjualan)
        // === DIPERBARUI: Kecualikan 'selesai' sehingga hanya INV_STATUS = 'pending' yang dihitung sebagai piutang ===
        $rowPiutang = $db->table('inv_penjualan')
            ->select('COALESCE(SUM(COALESCE(GRAND_TOTAL, 0)), 0) AS total_piutang', false)
            ->where('TGL_TRX <=', $tanggalCutoff)
            ->whereNotIn('LOWER(TRIM(COALESCE(INV_STATUS, "")))', ['', 'selesai'])
            ->get()
            ->getRowArray();
        // === AKHIR PERUBAHAN ===
        $piutangUsaha = (float) ($rowPiutang['total_piutang'] ?? 0);

        // 3. UTANG USAHA (dari pembelian_barang)
        // === DIPERBARUI: Kecualikan BUY_PAYMENT = 'lunas' & default BUY_TGL_TEMPO = '0000-00-00' ===
        $rowUtang = $db->table('pembelian_barang')
            ->select('COALESCE(SUM(COALESCE(JUMLAH, 0) * COALESCE(HARGA_BELI, 0)), 0) AS total_utang', false)
            ->where('TGL_BELI <=', $tanggalCutoff)
            ->whereNotIn('LOWER(TRIM(COALESCE(BUY_PAYMENT, "")))', ['', 'lunas']) // hanya mengambil 'belum lunas'
            ->whereNotIn('COALESCE(BUY_TGL_TEMPO, "")', ['0000-00-00'])           // default '0000-00-00' milik status 'lunas' dikecualikan
            ->groupStart()
            ->where('BUY_TGL_PELUNASAN IS NULL', null, false)
            ->orWhere('BUY_TGL_PELUNASAN', '0000-00-00')
            ->orWhere('BUY_TGL_PELUNASAN >', $tanggalCutoff)
            ->groupEnd()
            ->get()
            ->getRowArray();
        // === AKHIR PERUBAHAN ===
        $utangUsaha = (float) ($rowUtang['total_utang'] ?? 0);

        // 4. LABA BERSIH PENJUALAN TAHUN BERJALAN (dari inv_penjualan)
        // === DIPERBARUI: Hanya mengecualikan status kosong ('pending' & 'selesai' tetap dihitung sebagai penjualan valid) ===
        $rowLabaJual = $db->table('inv_penjualan')
            ->select('COALESCE(SUM(COALESCE(laba_bersih, 0)), 0) AS laba_penjualan', false)
            ->where('YEAR(TGL_TRX)', $tahunBerjalan)
            ->where('TGL_TRX <=', $tanggalCutoff)
            ->whereNotIn('LOWER(TRIM(COALESCE(INV_STATUS, "")))', [''])
            ->get()
            ->getRowArray();
        // === AKHIR PERUBAHAN ===
        $labaPenjualan = (float) ($rowLabaJual['laba_penjualan'] ?? 0);

        // 5. BEBAN OPERASIONAL TAHUN BERJALAN (Listrik, WiFi, dll. dari buku_kas)
        // === DIPERBARUI: Menggunakan $kategoriNonBeban sesuai isi KATEGORI_KAS di database ===
        $rowBebanOps = $db->table('buku_kas')
            ->select('COALESCE(SUM(COALESCE(PENGELUARAN_KAS, 0)), 0) AS total_beban', false)
            ->where('YEAR(TANGGAL_KAS)', $tahunBerjalan)
            ->where('TANGGAL_KAS <=', $tanggalCutoff)
            ->whereNotIn('LOWER(TRIM(COALESCE(KATEGORI_KAS, "")))', $kategoriNonBeban)
            ->get()
            ->getRowArray();
        // === AKHIR PERUBAHAN ===
        $bebanOperasional = (float) ($rowBebanOps['total_beban'] ?? 0);

        // Laba Tahun Berjalan = Laba Bersih Penjualan - Beban Operasional (Listrik, WiFi, dll.)
        $labaTahunBerjalan = $labaPenjualan - $bebanOperasional;

        // 6. REFERENSI SALDO BUKU KAS SISTEM (Pemasukan - Pengeluaran sampai tanggal cut-off)
        $rowKasSistem = $db->table('buku_kas')
            ->select('COALESCE(SUM(COALESCE(PEMASUKAN_KAS, 0)) - SUM(COALESCE(PENGELUARAN_KAS, 0)), 0) AS saldo_kas', false)
            ->where('TANGGAL_KAS <=', $tanggalCutoff)
            ->get()
            ->getRowArray();
        $referensiSaldoKas = (float) ($rowKasSistem['saldo_kas'] ?? 0);

        // 7. SALDO LABA DITAHAN (Akumulasi laba dari tahun-tahun sebelum tahun berjalan)
        // === DIPERBARUI: Menyesuaikan filter INV_STATUS dan $kategoriNonBeban ===
        $rowLabaLalu = $db->table('inv_penjualan')
            ->select('COALESCE(SUM(COALESCE(laba_bersih, 0)), 0) AS laba_lalu', false)
            ->where('YEAR(TGL_TRX) <', $tahunBerjalan)
            ->whereNotIn('LOWER(TRIM(COALESCE(INV_STATUS, "")))', [''])
            ->get()
            ->getRowArray();

        $rowBebanLalu = $db->table('buku_kas')
            ->select('COALESCE(SUM(COALESCE(PENGELUARAN_KAS, 0)), 0) AS beban_lalu', false)
            ->where('YEAR(TANGGAL_KAS) <', $tahunBerjalan)
            ->whereNotIn('LOWER(TRIM(COALESCE(KATEGORI_KAS, "")))', $kategoriNonBeban)
            ->get()
            ->getRowArray();
        // === AKHIR PERUBAHAN ===

        $labaDitahan = (float) ($rowLabaLalu['laba_lalu'] ?? 0) - (float) ($rowBebanLalu['beban_lalu'] ?? 0);

        // Ambil modal_disetor dari laporan neraca terakhir jika pernah diinput sebelumnya
        $neracaTerakhir = $this->orderBy('tanggal_cutoff', 'DESC')->first();
        $modalDisetor   = $neracaTerakhir ? (float) $neracaTerakhir['modal_disetor'] : 0;

        return [
            'persediaan_barang'   => $persediaan,
            'piutang_usaha'       => $piutangUsaha,
            'utang_usaha'         => $utangUsaha,
            'laba_penjualan'      => $labaPenjualan,
            'beban_operasional'   => $bebanOperasional,
            'laba_tahun_berjalan' => $labaTahunBerjalan,
            'laba_ditahan'        => $labaDitahan,
            'modal_disetor'       => $modalDisetor,
            'referensi_saldo_kas' => $referensiSaldoKas,
        ];
    }
}
