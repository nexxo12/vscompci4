<?php

/**
 * @var mixed $slip[]
 */
?>
<?php
$rupiah = static fn($value) => 'Rp ' . number_format((float) $value, 0, ',', '.');
$formatDate = static fn($date) => $date ? date('d-m-Y', strtotime($date)) : '-';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Slip Gaji - <?= esc($slip['nama_karyawan']); ?></title>
    <style>
        @page {
            margin: 5mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            color: #222;
            font: 13px Arial, sans-serif;
            margin: 0;
        }

        .slip {
            margin: 0 auto;
            max-width: 720px;
        }

        .company {
            border-bottom: 2px solid #222;
            padding-bottom: 12px;
            text-align: center;
        }

        .company h1 {
            font-size: 19px;
            margin: 0 0 5px;
        }

        .company p {
            margin: 0;
        }

        h2 {
            font-size: 17px;
            margin: 20px 0 12px;
            text-align: center;
        }

        table {
            border-collapse: collapse;
            width: 100%;
        }

        td {
            padding: 6px 4px;
            vertical-align: top;
        }

        .document-info td {
            width: 50%;
            text-align: left;
            vertical-align: top;
        }

        .document-label,
        .document-value {
            display: block;
        }

        .document-label {
            color: #666;
            font-size: 11px;
            margin-bottom: 3px;
        }

        .document-value {
            overflow-wrap: anywhere;
        }

        .items {
            margin-top: 16px;
        }

        .items td {
            border-bottom: 1px solid #ddd;
        }

        .items td:last-child {
            text-align: right;
            white-space: nowrap;
        }

        .total td {
            border-top: 2px solid #222;
            font-size: 15px;
            font-weight: bold;
            padding-top: 10px;
        }

        .signatures {
            margin-top: 38px;
        }

        .signatures td {
            text-align: center;
            width: 50%;
        }

        .signature-space {
            height: 65px;
        }

        .print-button {
            background: #5e72e4;
            border: 0;
            border-radius: 4px;
            color: white;
            cursor: pointer;
            margin: 20px 0;
            padding: 9px 16px;
        }

        @media print {

            html,
            body {
                margin: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }

            .slip,
            table {
                width: 100%;
            }

            .slip {
                width: 100%;
                max-width: 100%;
                margin: 0;
                padding: 10px 15px;
            }

            .print-button {
                display: none;
            }
        }
    </style>
</head>

<body>
    <main class="slip">
        <header class="company">
            <h1>PT VINORIOUS SUKSES KOMPUTINDO</h1>
            <p>Slip Pembayaran Gaji Karyawan</p>
        </header>
        <h2>SLIP GAJI PERIODE <?= esc(date('m-Y', strtotime($slip['periode_gaji']))); ?></h2>
        <table class="details document-info">
            <tr>
                <td>
                    <strong class="document-label">No. Surat</strong>
                    <span class="document-value"><?= esc($slip['nomor_surat'] ?? '-'); ?></span>
                </td>
                <td>
                    <strong class="document-label">Tanggal Pembayaran</strong>
                    <span class="document-value"><?= esc($formatDate($slip['payment_gaji'])); ?></span>
                </td>
            </tr>
            <tr>
                <td>
                    <strong class="document-label">Nama Karyawan</strong>
                    <span class="document-value"><?= esc($slip['nama_karyawan']); ?></span>
                </td>
                <td>
                    <strong class="document-label">NIK</strong>
                    <span class="document-value"><?= esc($slip['nik_karyawan']); ?></span>
                </td>
            </tr>
            <tr>
                <td>
                    <strong class="document-label">Jabatan</strong>
                    <span class="document-value"><?= esc($slip['nama_jabatan']); ?> - <?= esc($slip['departement_jabatan']); ?></span>
                </td>
                <td>
                    <strong class="document-label">Periode Gaji</strong>
                    <span class="document-value"><?= esc(date('F Y', strtotime($slip['periode_gaji']))); ?></span>
                </td>
            </tr>
            <tr>
                <td>
                    <strong class="document-label">Bank Pembayaran</strong>
                    <span class="document-value"><?= esc($slip['bank_rekening_karyawan'] ?: '-'); ?></span>
                </td>
                <td>
                    <strong class="document-label">Nomor Rekening</strong>
                    <span class="document-value"><?= esc($slip['nomor_rekening_karyawan'] ?: '-'); ?></span>
                </td>
            </tr>
            <tr>
                <td colspan="2">
                    <strong class="document-label">Nama Pemilik Rekening</strong>
                    <span class="document-value"><?= esc($slip['nama_rekening_karyawan'] ?: '-'); ?></span>
                </td>
            </tr>
        </table>
        <table class="items">
            <tr>
                <td>Gaji Pokok</td>
                <td><?= esc($rupiah($slip['gaji_pokok'])); ?></td>
            </tr>
            <tr>
                <td>Tunjangan</td>
                <td><?= esc($rupiah($slip['tunjangan_gaji'])); ?></td>
            </tr>
            <tr>
                <td>Insentif</td>
                <td><?= esc($rupiah($slip['insentif_gaji'] ?? 0)); ?></td>
            </tr>
            <tr>
                <td>Lembur</td>
                <td><?= esc($rupiah($slip['lembur_gaji'])); ?></td>
            </tr>
            <tr>
                <td>Potongan</td>
                <td>(<?= esc($rupiah($slip['potongan_gaji'])); ?>)</td>
            </tr>
            <tr>
                <td>Potongan PPH</td>
                <td>(<?= esc($rupiah($slip['pph_gaji'] ?? 0)); ?>)</td>
            </tr>
            <tr>
                <td>Keterangan</td>
                <td><?= esc($slip['keterangan_gaji'] ?: '-'); ?></td>
            </tr>
            <tr class="total">
                <td>Total Diterima (Take Home Pay)</td>
                <td><?= esc($rupiah($slip['total_gaji'])); ?></td>
            </tr>
        </table>
        <table class="signatures">
            <tr>
                <td>Penerima</td>
                <td>Direktur Utama</td>
            </tr>
            <tr>
                <td class="signature-space"></td>
                <td class="signature-space"></td>
            </tr>
            <tr>
                <td>( <?= esc($slip['nama_karyawan']); ?> )</td>
                <td>( Ravino Rahman, S.Kom )</td>
            </tr>
        </table>
        <button type="button" class="print-button" onclick="window.print()">Cetak Slip</button>
    </main>
</body>

</html>