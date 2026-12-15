<?php
/**
 * @var string $tittle
 * @var array<string, mixed> $mutasi
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($tittle); ?></title>
    <style>
        body {
            color: #111;
            font-family: Arial, sans-serif;
            font-size: 13px;
            margin: 24px auto;
            max-width: 800px;
        }

        h1, h2, p {
            margin: 0;
        }

        .header {
            border-bottom: 2px solid #222;
            margin-bottom: 20px;
            padding-bottom: 12px;
            text-align: center;
        }

        .header h1 {
            font-size: 20px;
            margin-bottom: 5px;
        }

        .header h2 {
            font-size: 17px;
            margin-top: 16px;
        }

        .meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 18px;
        }

        .meta p {
            line-height: 1.8;
        }

        table {
            border-collapse: collapse;
            margin-top: 8px;
            width: 100%;
        }

        th, td {
            border: 1px solid #333;
            padding: 9px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #f2f2f2;
            width: 28%;
        }

        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 52px;
            text-align: center;
        }

        .signature {
            width: 40%;
        }

        .signature-space {
            height: 75px;
        }

        .toolbar {
            margin: 20px auto;
            max-width: 800px;
            text-align: right;
        }

        .toolbar button {
            background: #007bff;
            border: 0;
            border-radius: 4px;
            color: white;
            cursor: pointer;
            padding: 9px 16px;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 14mm;
            }

            body {
                margin: 0;
                max-width: none;
            }

            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <button type="button" onclick="window.print()">Cetak Tanda Terima</button>
    </div>

    <header class="header">
        <h1>VSKOMPUTER</h1>
        <p>Tanda Terima Mutasi Barang Gudang</p>
        <h2><?= esc($mutasi['NO_MUTASI']); ?></h2>
    </header>

    <section class="meta">
        <p>
            <strong>Tanggal:</strong> <?= esc(date('d-m-Y', strtotime($mutasi['TANGGAL_MUTASI']))); ?><br>
            <strong>Petugas:</strong> <?= esc($mutasi['NAMA_LOGIN'] ?? '-'); ?>
        </p>
        <p>
            <strong>Asal:</strong> <?= esc($mutasi['ASAL']); ?><br>
            <strong>Tujuan:</strong> <?= esc($mutasi['TUJUAN']); ?>
        </p>
    </section>

    <p>Dengan ini diterima/dikeluarkan barang dengan rincian sebagai berikut:</p>
    <table>
        <tbody>
            <tr>
                <th>Kode Barang</th>
                <td><?= esc($mutasi['ID_BARANG']); ?></td>
            </tr>
            <tr>
                <th>Nama Barang</th>
                <td><?= esc($mutasi['NAMA_BARANG']); ?></td>
            </tr>
            <tr>
                <th>Jumlah</th>
                <td><?= (int) $mutasi['QTY']; ?> <?= esc($mutasi['SATUAN'] ?? 'unit'); ?></td>
            </tr>
            <tr>
                <th>Referensi Transaksi / RMA</th>
                <td><?= esc($mutasi['REF_TRANSAKSI'] ?: '-'); ?></td>
            </tr>
            <tr>
                <th>Keterangan</th>
                <td><?= nl2br(esc($mutasi['KETERANGAN'] ?: '-')); ?></td>
            </tr>
        </tbody>
    </table>

    <div class="signatures">
        <div class="signature">
            <strong>Diserahkan oleh</strong>
            <div class="signature-space"></div>
            <p>(________________________)</p>
        </div>
        <div class="signature">
            <strong>Diterima oleh</strong>
            <div class="signature-space"></div>
            <p>(________________________)</p>
        </div>
    </div>

    <script>
        window.addEventListener('load', function() {
            window.print();
        });
    </script>
</body>
</html>
