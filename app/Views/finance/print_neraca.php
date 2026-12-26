<?php
$default = [
    'periode_label'            => '-',
    'tanggal_cutoff'           => date('Y-m-d'),
    'kas_tunai'                => 0,
    'kas_bank'                 => 0,
    'kas_marketplace'          => 0,
    'piutang_usaha'            => 0,
    'persediaan_barang'        => 0,
    'persediaan_rma'           => 0,
    'biaya_dibayar_dimuka'     => 0,
    'aset_tetap'               => 0,
    'akumulasi_penyusutan'     => 0,
    'utang_usaha'              => 0,
    'utang_pajak'              => 0,
    'utang_biaya_operasional'  => 0,
    'utang_pemegang_saham'     => 0,
    'modal_disetor'            => 0,
    'laba_ditahan'             => 0,
    'laba_tahun_berjalan'      => 0,
    'dividen_interim'          => 0,
    'total_aset'               => 0,
    'total_liabilitas_ekuitas' => 0,
    'catatan'                  => '',
];

$n               = array_merge($default, $neraca ?? []);
$totalKas        = $n['kas_tunai'] + $n['kas_bank'] + $n['kas_marketplace'];
$totalAsetLancar = $totalKas + $n['piutang_usaha'] + $n['persediaan_barang'] + $n['persediaan_rma'] + $n['biaya_dibayar_dimuka'];
$asetTetapBersih = $n['aset_tetap'] - $n['akumulasi_penyusutan'];
$totalLiabilitas = $n['utang_usaha'] + $n['utang_pajak'] + $n['utang_biaya_operasional'] + $n['utang_pemegang_saham'];
$totalEkuitas    = $n['modal_disetor'] + $n['laba_ditahan'] + $n['laba_tahun_berjalan'] - $n['dividen_interim'];
$tglCetak        = date('d F Y', strtotime($n['tanggal_cutoff']));
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Neraca - <?= esc($n['periode_label']) ?></title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            font-size: 12.5px;
            color: #1e293b;
            background: #f1f5f9;
            padding: 20px;
        }

        .toolbar {
            max-width: 960px;
            margin: 0 auto 12px auto;
            text-align: right;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            background: #254e7c;
            color: #fff;
            font-weight: 600;
            cursor: pointer;
        }

        .sheet {
            max-width: 960px;
            margin: 0 auto;
            background: #fff;
            padding: 30px 36px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .kop {
            text-align: center;
            border-bottom: 2px solid #254e7c;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }

        .kop h1 {
            font-size: 18px;
            color: #254e7c;
            letter-spacing: 0.5px;
        }

        .kop h2 {
            font-size: 15px;
            margin-top: 4px;
            text-transform: uppercase;
        }

        .kop p {
            font-size: 12px;
            color: #475569;
            margin-top: 3px;
        }

        .grid-neraca {
            display: flex;
            gap: 20px;
            align-items: stretch;
        }

        .col-half {
            width: 50%;
            display: flex;
            flex-direction: column;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            flex: 1;
        }

        th {
            background: #254e7c;
            color: #fff;
            text-align: left;
            padding: 7px 10px;
            font-size: 12px;
        }

        td {
            padding: 5px 10px;
            border-bottom: 1px solid #e2e8f0;
        }

        .sec-title td {
            font-weight: 700;
            background: #f8fafc;
            color: #0f172a;
            padding-top: 8px;
        }

        .sub-item td:first-child {
            padding-left: 24px;
            color: #334155;
        }

        .subtotal td {
            font-weight: 700;
            border-top: 1px solid #94a3b8;
            border-bottom: 1px solid #94a3b8;
            background: #f1f5f9;
        }

        .grand-total td {
            font-weight: 700;
            font-size: 13px;
            background: #eff6ff;
            color: #1e3a8a;
            border-top: 2px solid #254e7c;
            border-bottom: 2px solid #254e7c;
            padding: 8px 10px;
        }

        .text-right {
            text-align: right;
        }

        .catatan-box {
            margin-top: 16px;
            padding: 10px 12px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            font-size: 11.5px;
            line-height: 1.5;
        }

        .ttd-wrap {
            display: flex;
            justify-content: flex-end;
            margin-top: 32px;
        }

        .ttd-box {
            width: 240px;
            text-align: center;
        }

        .ttd-space {
            height: 65px;
        }

        .ttd-name {
            font-weight: 700;
            border-top: 1px solid #334155;
            padding-top: 4px;
        }

        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }

            .no-print {
                display: none !important;
            }

            .sheet {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }

            th,
            .grand-total td,
            .sec-title td,
            .subtotal td {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>
    <div class="toolbar no-print">
        <button class="btn" onclick="window.print()">Cetak / Simpan PDF (A4)</button>
    </div>

    <div class="sheet">
        <div class="kop">
            <h1>PT VINORIOUS SUKSES KOMPUTINDO</h1>
            <h2>LAPORAN POSISI KEUANGAN (NERACA)</h2>
            <p><?= esc($n['periode_label']) ?> — Per Tanggal <?= esc($tglCetak) ?> (Dinyatakan dalam Rupiah)</p>
        </div>

        <div class="grid-neraca">
            <!-- SISI KIRI: ASET -->
            <div class="col-half">
                <table>
                    <thead>
                        <tr>
                            <th>ASET</th>
                            <th class="text-right" width="36%">JUMLAH (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="sec-title">
                            <td colspan="2">ASET LANCAR</td>
                        </tr>
                        <tr>
                            <td colspan="2" style="font-weight:600;">Kas dan Setara Kas:</td>
                        </tr>
                        <tr class="sub-item">
                            <td>Kas Tunai (Brankas / Toko)</td>
                            <td class="text-right"><?= number_format($n['kas_tunai'], 0, ',', '.') ?></td>
                        </tr>
                        <tr class="sub-item">
                            <td>Kas Bank (Rekening Perusahaan)</td>
                            <td class="text-right"><?= number_format($n['kas_bank'], 0, ',', '.') ?></td>
                        </tr>
                        <tr class="sub-item">
                            <td>Saldo Marketplace (Escrow)</td>
                            <td class="text-right"><?= number_format($n['kas_marketplace'], 0, ',', '.') ?></td>
                        </tr>
                        <tr class="subtotal">
                            <td>Jumlah Kas dan Setara Kas</td>
                            <td class="text-right"><?= number_format($totalKas, 0, ',', '.') ?></td>
                        </tr>
                        <tr>
                            <td>Piutang Usaha</td>
                            <td class="text-right"><?= number_format($n['piutang_usaha'], 0, ',', '.') ?></td>
                        </tr>
                        <tr>
                            <td>Persediaan Barang Dagang (Gudang Utama)</td>
                            <td class="text-right"><?= number_format($n['persediaan_barang'], 0, ',', '.') ?></td>
                        </tr>
                        <tr class="sub-item">
                            <td>Persediaan RMA / Rusak</td>
                            <td class="text-right"><?= number_format($n['persediaan_rma'], 0, ',', '.') ?></td>
                        </tr>
                        <tr>
                            <td>Biaya Dibayar Dimuka</td>
                            <td class="text-right"><?= number_format($n['biaya_dibayar_dimuka'], 0, ',', '.') ?></td>
                        </tr>
                        <tr class="subtotal">
                            <td>Total Aset Lancar</td>
                            <td class="text-right"><?= number_format($totalAsetLancar, 0, ',', '.') ?></td>
                        </tr>

                        <tr class="sec-title">
                            <td colspan="2">ASET TIDAK LANCAR</td>
                        </tr>
                        <tr>
                            <td>Aset Tetap (Peralatan & Inventaris)</td>
                            <td class="text-right"><?= number_format($n['aset_tetap'], 0, ',', '.') ?></td>
                        </tr>
                        <tr>
                            <td>Akumulasi Penyusutan</td>
                            <td class="text-right">(<?= number_format($n['akumulasi_penyusutan'], 0, ',', '.') ?>)</td>
                        </tr>
                        <tr class="subtotal">
                            <td>Total Aset Tidak Lancar</td>
                            <td class="text-right"><?= number_format($asetTetapBersih, 0, ',', '.') ?></td>
                        </tr>

                        <tr class="grand-total">
                            <td>TOTAL ASET</td>
                            <td class="text-right">Rp <?= number_format($n['total_aset'], 0, ',', '.') ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- SISI KANAN: LIABILITAS & EKUITAS -->
            <div class="col-half">
                <table>
                    <thead>
                        <tr>
                            <th>LIABILITAS DAN EKUITAS</th>
                            <th class="text-right" width="36%">JUMLAH (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="sec-title">
                            <td colspan="2">LIABILITAS</td>
                        </tr>
                        <tr>
                            <td>Utang Usaha</td>
                            <td class="text-right"><?= number_format($n['utang_usaha'], 0, ',', '.') ?></td>
                        </tr>
                        <tr>
                            <td>Utang Pajak (PPh Final UMKM 0,5%)</td>
                            <td class="text-right"><?= number_format($n['utang_pajak'], 0, ',', '.') ?></td>
                        </tr>
                        <tr>
                            <td>Utang Biaya Operasional (Listrik & WiFi)</td>
                            <td class="text-right"><?= number_format($n['utang_biaya_operasional'], 0, ',', '.') ?></td>
                        </tr>
                        <tr>
                            <td>Utang Pemegang Saham</td>
                            <td class="text-right"><?= number_format($n['utang_pemegang_saham'], 0, ',', '.') ?></td>
                        </tr>
                        <tr class="subtotal">
                            <td>Total Liabilitas</td>
                            <td class="text-right"><?= number_format($totalLiabilitas, 0, ',', '.') ?></td>
                        </tr>

                        <tr class="sec-title">
                            <td colspan="2">EKUITAS</td>
                        </tr>
                        <tr>
                            <td>Modal Disetor</td>
                            <td class="text-right"><?= number_format($n['modal_disetor'], 0, ',', '.') ?></td>
                        </tr>
                        <tr>
                            <td>Saldo Laba Ditahan</td>
                            <td class="text-right"><?= number_format($n['laba_ditahan'], 0, ',', '.') ?></td>
                        </tr>
                        <tr>
                            <td>Laba / (Rugi) Tahun Berjalan</td>
                            <td class="text-right"><?= number_format($n['laba_tahun_berjalan'], 0, ',', '.') ?></td>
                        </tr>
                        <tr>
                            <td>Dividen Interim (-)</td>
                            <td class="text-right">(<?= number_format($n['dividen_interim'], 0, ',', '.') ?>)</td>
                        </tr>
                        <tr class="subtotal">
                            <td>Total Ekuitas</td>
                            <td class="text-right"><?= number_format($totalEkuitas, 0, ',', '.') ?></td>
                        </tr>

                        <tr class="grand-total">
                            <td>TOTAL LIABILITAS DAN EKUITAS</td>
                            <td class="text-right">Rp <?= number_format($n['total_liabilitas_ekuitas'], 0, ',', '.') ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <?php if (!empty($n['catatan'])): ?>
            <div class="catatan-box">
                <strong>Catatan Atas Laporan Keuangan (SAK EMKM):</strong><br>
                <?= nl2br(esc($n['catatan'])) ?>
            </div>
        <?php endif; ?>

        <div class="ttd-wrap">
            <div class="ttd-box">
                <div>Surabaya, <?= esc($tglCetak) ?></div>
                <div>Direktur PT Vinorious Sukses Komputindo,</div>
                <div class="ttd-space"></div>
                <div class="ttd-name">Ravino Rahman</div>
            </div>
        </div>
    </div>
</body>

</html>