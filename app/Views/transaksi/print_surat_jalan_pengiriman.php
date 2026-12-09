<?php
/**
 * @var string $tittle
 * @var array<int, array<string, mixed>> $viewsuratjalan
 */
$header = $viewsuratjalan[0] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($tittle) ?></title>
    <?= $this->include('layout/header_head'); ?>
    <style>
        body {
            color: #111;
            font-size: 13px;
            margin: 20px;
        }

        .shipment-table,
        .shipment-table th,
        .shipment-table td {
            border: 1px solid #222;
            border-collapse: collapse;
        }

        .shipment-table th,
        .shipment-table td {
            padding: 7px;
        }

        @media print {
            @page { margin: 12mm; }
            body { margin: 0; }
        }
    </style>
</head>
<body>
    <table width="100%">
        <tr>
            <td>
                <h3 style="margin:0;">Vinorious Computer</h3>
                <div>Jl. Semampir Barat 8/25, Sukolilo - SBY</div>
                <div>081-367-088-073 | www.vskomputer.com</div>
            </td>
            <td style="text-align:right;">
                <h2>SURAT JALAN PENGIRIMAN</h2>
                <strong>No. Surat:</strong> <?= esc($header['SURAT_NOMOR'] ?? '-') ?><br>
                <strong>Tanggal:</strong> <?= esc($header['SURAT_TANGGAL'] ?? '-') ?>
            </td>
        </tr>
    </table>
    <hr>
    <p>
        <strong>Kepada:</strong> <?= esc($header['SURAT_KEPADA'] ?? '-') ?><br>
        <strong>Alamat & HP:</strong> <?= esc($header['SURAT_ALAMAT'] ?? '-') ?><br>
        <strong>Total Coly:</strong> <?= esc($header['SURAT_COLY'] ?? '-') ?>
    </p>
    <table class="shipment-table" width="100%">
        <thead>
            <tr>
                <th width="6%">No.</th>
                <th width="20%">No. Invoice</th>
                <th>Nama Barang</th>
                <th width="12%">Qty</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($viewsuratjalan as $index => $item) : ?>
                <tr>
                    <td style="text-align:center;"><?= $index + 1 ?></td>
                    <td><?= esc($item['SURAT_INVOICE'] ?? '-') ?></td>
                    <td><?= esc($item['SURAT_BARANG'] ?? '-') ?></td>
                    <td style="text-align:center;"><?= esc($item['SURAT_QTY'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php if (!empty($header['SURAT_KETERANGAN'])) : ?>
        <p><strong>Keterangan:</strong> <?= esc($header['SURAT_KETERANGAN']) ?></p>
    <?php endif; ?>
    <table width="100%" style="margin-top:32px;">
        <tr>
            <td width="50%" style="text-align:center;">Pengirim<br><br><br><br>(________________)</td>
            <td width="50%" style="text-align:center;">Penerima<br><br><br><br>(________________)</td>
        </tr>
    </table>
    <script>
        window.print();
    </script>
</body>
</html>
