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
        'persediaan_rma',
        'biaya_dibayar_dimuka',
        'aset_tetap',
        'akumulasi_penyusutan',
        'utang_usaha',
        'utang_pajak',
        'utang_biaya_operasional',
        'utang_pemegang_saham',
        'modal_disetor',
        'laba_ditahan',
        'laba_tahun_berjalan',
        'dividen_interim',
        'total_aset',
        'total_liabilitas_ekuitas',
        'catatan',
        'status_laporan',
    ];

    /**
     * Menarik data otomatis dari tabel transaksi & master per tanggal cut-off
     * Berlaku khusus mulai operasional PT: 1 Oktober 2026
     */
    public function hitungPosisiOtomatis(string $tanggalCutoff): array
    {
        $db             = \Config\Database::connect();
        $tabelBarang    = 'master_barang';

        // === TAMBAHAN: Tanggal mulai operasional PT (setelah pendirian akhir Sept 2026) ===
        $tanggalMulaiPt = '2026-10-01';

        // Pengaman jika user memilih tanggal cut-off sebelum PT mulai beroperasi
        if ($tanggalCutoff < $tanggalMulaiPt) {
            return [
                'aset_tetap'          => 0,
                'akumulasi_penyusutan' => 0,
                'persediaan_barang'   => 0,
                'persediaan_rma'      => 0,
                'piutang_usaha'       => 0,
                'utang_usaha'         => 0,
                'utang_pemegang_saham' => 0,
                'laba_penjualan'      => 0,
                'beban_operasional'   => 0,
                'laba_tahun_berjalan' => 0,
                'laba_ditahan'        => 0,
                'modal_disetor'       => 0,
                'dividen_interim'     => 0,
                'referensi_saldo_kas' => 0,
            ];
        }

        $tahunBerjalan      = date('Y', strtotime($tanggalCutoff));
        $awalTahunKalender  = $tahunBerjalan . '-01-01';
        // Untuk tahun 2026 batas awalnya 2026-10-01; untuk tahun 2027 dst otomatis 1 Januari
        $batasAwalTahunIni  = max($tanggalMulaiPt, $awalTahunKalender);
        // === AKHIR TAMBAHAN ===

        // Daftar KATEGORI_KAS non-beban pada tabel buku_kas
        $kategoriNonBeban = [
            '',
            'Aktivitas Pendanaan',
            'Persediaan Barang Dagang',
            'Pendapatan Usaha',
            'Aktiva Tetap (ASET)',
            'Pengembalian Dana (Refund)',
        ];

        // 1. PERSEDIAAN BARANG DAGANG (Master Barang: STOK * HARGA_BELI_MASTER, khusus STOK > 0)
        // === DIPERBARUI: Menambahkan filter STOK > 0 ===
        $rowPersediaan = $db->table($tabelBarang)
            ->select('COALESCE(SUM(COALESCE(STOK, 0) * COALESCE(HARGA_BELI_MASTER, 0)), 0) AS total_persediaan', false)
            ->where('STOK >', 0)
            ->get()
            ->getRowArray();
        // === AKHIR PERUBAHAN ===
        $persediaan = (float) ($rowPersediaan['total_persediaan'] ?? 0);
        $persediaanRma = (float) (new GudangReturModel($db))->ringkasan()['TOTAL_VALUASI'];

        // 2. PIUTANG USAHA (dari inv_penjualan mulai 1 Okt 2026 s/d tanggal cut-off)
        // === DIPERBARUI: Tambahkan filter TGL_TRX >= $tanggalMulaiPt ===
        $rowPiutang = $db->table('inv_penjualan')
            ->select('COALESCE(SUM(COALESCE(GRAND_TOTAL, 0)), 0) AS total_piutang', false)
            ->where('TGL_TRX >=', $tanggalMulaiPt)
            ->where('TGL_TRX <=', $tanggalCutoff)
            ->whereNotIn('LOWER(TRIM(COALESCE(INV_STATUS, "")))', ['', 'selesai'])
            ->get()
            ->getRowArray();
        // === AKHIR PERUBAHAN ===
        $piutangUsaha = (float) ($rowPiutang['total_piutang'] ?? 0);

        // 3. UTANG USAHA: pembelian Tempo yang belum dilunasi pada tanggal cut-off
        $rowUtang = $db->table('pembelian_barang')
            ->select('COALESCE(SUM(COALESCE(JUMLAH, 0) * COALESCE(HARGA_BELI, 0)), 0) AS total_utang', false)
            ->where('TGL_BELI >=', $tanggalMulaiPt)
            ->where('TGL_BELI <=', $tanggalCutoff)
            ->where('LOWER(TRIM(COALESCE(BUY_PAYMENT, "")))', 'tempo')
            ->groupStart()
            ->where('BUY_TGL_PELUNASAN', null)
            ->orWhere('BUY_TGL_PELUNASAN', '')
            ->orWhere('BUY_TGL_PELUNASAN', '0000-00-00')
            ->orWhere('BUY_TGL_PELUNASAN >', $tanggalCutoff)
            ->groupEnd()
            ->get()
            ->getRowArray();
        $utangUsaha = (float) ($rowUtang['total_utang'] ?? 0);

        // 4. LABA BERSIH PENJUALAN TAHUN BERJALAN (mulai $batasAwalTahunIni s/d tanggal cut-off)
        // === DIPERBARUI: Menggunakan rentang $batasAwalTahunIni s/d $tanggalCutoff ===
        $rowLabaJual = $db->table('inv_penjualan')
            ->select('COALESCE(SUM(COALESCE(laba_bersih, 0)), 0) AS laba_penjualan', false)
            ->where('TGL_TRX >=', $batasAwalTahunIni)
            ->where('TGL_TRX <=', $tanggalCutoff)
            ->whereNotIn('LOWER(TRIM(COALESCE(INV_STATUS, "")))', [''])
            ->get()
            ->getRowArray();
        // === AKHIR PERUBAHAN ===
        $labaPenjualan = (float) ($rowLabaJual['laba_penjualan'] ?? 0);

        // 5. BEBAN OPERASIONAL TAHUN BERJALAN (Listrik, WiFi, dll. dari buku_kas mulai $batasAwalTahunIni)
        // === DIPERBARUI: Menggunakan rentang $batasAwalTahunIni s/d $tanggalCutoff ===
        $rowBebanOps = $db->table('buku_kas')
            ->select('COALESCE(SUM(COALESCE(PENGELUARAN_KAS, 0)), 0) AS total_beban', false)
            ->where('TANGGAL_KAS >=', $batasAwalTahunIni)
            ->where('TANGGAL_KAS <=', $tanggalCutoff)
            ->whereNotIn('LOWER(TRIM(COALESCE(KATEGORI_KAS, "")))', $kategoriNonBeban)
            ->get()
            ->getRowArray();
        // === AKHIR PERUBAHAN ===
        $bebanOperasional = (float) ($rowBebanOps['total_beban'] ?? 0);

        // Laba Tahun Berjalan = Laba Bersih Penjualan - Beban Operasional (Listrik, WiFi, dll.)
        $labaTahunBerjalan = $labaPenjualan - $bebanOperasional;

        // 6. DIVIDEN INTERIM: pembayaran dikurangi refund sejak operasional hingga cut-off
        $rowDividen = $db->table('buku_kas')
            ->select('COALESCE(SUM(COALESCE(PENGELUARAN_KAS, 0)) - SUM(COALESCE(PEMASUKAN_KAS, 0)), 0) AS dividen_interim', false)
            ->where('TANGGAL_KAS >=', $tanggalMulaiPt)
            ->where('TANGGAL_KAS <=', $tanggalCutoff)
            ->where('LOWER(TRIM(COALESCE(KATEGORI_KAS, "")))', 'aktivitas pendanaan')
            ->like('RINCIAN_KAS', 'dividen', 'both')
            ->get()
            ->getRowArray();
        $dividenInterim = (float) ($rowDividen['dividen_interim'] ?? 0);

        // 7. UTANG PEMEGANG SAHAM: dana pribadi masuk dikurangi pengembaliannya
        $rowUtangPemegangSaham = $db->table('buku_kas')
            ->select('COALESCE(SUM(COALESCE(PEMASUKAN_KAS, 0)) - SUM(COALESCE(PENGELUARAN_KAS, 0)), 0) AS utang_pemegang_saham', false)
            ->where('TANGGAL_KAS >=', $tanggalMulaiPt)
            ->where('TANGGAL_KAS <=', $tanggalCutoff)
            ->where('LOWER(TRIM(COALESCE(KATEGORI_KAS, "")))', 'aktivitas pendanaan')
            ->notLike('RINCIAN_KAS', 'modal', 'both')
            ->notLike('RINCIAN_KAS', 'dividen', 'both')
            ->notLike('RINCIAN_KAS', 'stok', 'both')
            ->get()
            ->getRowArray();
        $utangPemegangSaham = (float) ($rowUtangPemegangSaham['utang_pemegang_saham'] ?? 0);

        //================================================================================================================
        // 8. REFERENSI SALDO BUKU KAS SISTEM (Arus kas PT mulai 1 Okt 2026 s/d tanggal cut-off)
        // === DIPERBARUI: Tambahkan filter TANGGAL_KAS >= $tanggalMulaiPt ===
        $rowKasSistem = $db->table('buku_kas')
            ->select('COALESCE(SUM(COALESCE(PEMASUKAN_KAS, 0)) - SUM(COALESCE(PENGELUARAN_KAS, 0)), 0) AS saldo_kas', false)
            ->where('TANGGAL_KAS >=', $tanggalMulaiPt)
            ->where('TANGGAL_KAS <=', $tanggalCutoff)
            ->get()
            ->getRowArray();
        // === AKHIR PERUBAHAN ===
        $referensiSaldoKas = (float) ($rowKasSistem['saldo_kas'] ?? 0);

        // 9. SALDO LABA DITAHAN (analogi tabungan laba bersih PT sebelum tahun berjalan, mulai 1 Okt 2026 s/d 31 Des 2026)
        // === DIPERBARUI: Tambahkan filter >= $tanggalMulaiPt (untuk tahun 2026 hasilnya otomatis Rp 0) ===
        $rowLabaLalu = $db->table('inv_penjualan')
            ->select('COALESCE(SUM(COALESCE(laba_bersih, 0)), 0) AS laba_lalu', false)
            ->where('TGL_TRX >=', $tanggalMulaiPt)
            ->where('YEAR(TGL_TRX) <', $tahunBerjalan)
            ->whereNotIn('LOWER(TRIM(COALESCE(INV_STATUS, "")))', [''])
            ->get()
            ->getRowArray();

        $rowBebanLalu = $db->table('buku_kas')
            ->select('COALESCE(SUM(COALESCE(PENGELUARAN_KAS, 0)), 0) AS beban_lalu', false)
            ->where('TANGGAL_KAS >=', $tanggalMulaiPt)
            ->where('YEAR(TANGGAL_KAS) <', $tahunBerjalan)
            ->whereNotIn('LOWER(TRIM(COALESCE(KATEGORI_KAS, "")))', $kategoriNonBeban)
            ->get()
            ->getRowArray();
        // === AKHIR PERUBAHAN ===

        $labaDitahan = (float) ($rowLabaLalu['laba_lalu'] ?? 0) - (float) ($rowBebanLalu['beban_lalu'] ?? 0);

        // Ambil modal_disetor dari laporan neraca terakhir jika pernah diinput sebelumnya
        $neracaTerakhir = $this->orderBy('tanggal_cutoff', 'DESC')->first();
        $modalDisetor   = $neracaTerakhir ? (float) $neracaTerakhir['modal_disetor'] : 0;

        // 10. ASET TETAP berdasarkan arus kas kategori "Aktiva Tetap (ASET)" (kas keluar - kas masuk/refund)
        $rowAsetKas = $db->table('buku_kas')
            ->select('COALESCE(SUM(COALESCE(PENGELUARAN_KAS, 0)) - SUM(COALESCE(PEMASUKAN_KAS, 0)), 0) AS aset_tetap', false)
            ->where('TANGGAL_KAS >=', $tanggalMulaiPt)
            ->where('TANGGAL_KAS <=', $tanggalCutoff)
            ->where('LOWER(TRIM(COALESCE(KATEGORI_KAS, "")))', 'aktiva tetap (aset)')
            ->get()
            ->getRowArray();
        $asetTetap = max(0.0, (float) ($rowAsetKas['aset_tetap'] ?? 0));

        // Akumulasi penyusutan garis lurus dari register aset hasil pembelian (selaras dengan basis kas)
        $akumulasiPenyusutan = 0.0;
        $cutoff = new \DateTimeImmutable($tanggalCutoff);
        $rowsAset = $db->table('aset_inventaris')
            ->select('HARGA_PEROLEHAN, NILAI_RESIDU, MASA_MANFAAT_BULAN, TGL_PEROLEHAN')
            ->where('STATUS_ASET', 'AKTIF')
            ->where('SUMBER_ASET', 'PEMBELIAN')
            ->where('TGL_PEROLEHAN <=', $tanggalCutoff)
            ->get()
            ->getResultArray();
        foreach ($rowsAset as $aset) {
            $harga  = (float) ($aset['HARGA_PEROLEHAN'] ?? 0);
            $residu = (float) ($aset['NILAI_RESIDU'] ?? 0);
            $masa   = (int) ($aset['MASA_MANFAAT_BULAN'] ?? 0);
            $perolehan = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $aset['TGL_PEROLEHAN']);
            if (!$perolehan || $masa <= 0 || $harga <= $residu) {
                continue;
            }
            $bulan = max(0, ((int) $cutoff->format('Y') - (int) $perolehan->format('Y')) * 12
                + ((int) $cutoff->format('m') - (int) $perolehan->format('m')));
            $akumulasiPenyusutan += min((($harga - $residu) / $masa) * $bulan, $harga - $residu);
        }

        return [
            'aset_tetap'           => $asetTetap,
            'akumulasi_penyusutan' => round($akumulasiPenyusutan),
            'persediaan_barang'   => $persediaan,
            'persediaan_rma'      => $persediaanRma,
            'piutang_usaha'       => $piutangUsaha,
            'utang_usaha'         => $utangUsaha,
            'laba_penjualan'      => $labaPenjualan,
            'beban_operasional'   => $bebanOperasional,
            'laba_tahun_berjalan' => $labaTahunBerjalan,
            'laba_ditahan'        => $labaDitahan,
            'modal_disetor'       => $modalDisetor,
            'utang_pemegang_saham' => $utangPemegangSaham,
            'dividen_interim'     => $dividenInterim,
            'referensi_saldo_kas' => $referensiSaldoKas,
        ];
    }
}
