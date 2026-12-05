<?php
$proforma = $proforma ?? [];
$items    = $proforma['items'] ?? [];
$tanggal  = !empty($proforma['tanggal']) ? date('d/m/Y', strtotime($proforma['tanggal'])) : date('d/m/Y');
$invoice  = $proforma['invoice'] ?? '-';
$nama     = !empty($proforma['nama']) ? $proforma['nama'] : '-';
$alamat   = !empty($proforma['alamat']) ? $proforma['alamat'] : '-';
$note     = trim((string) ($proforma['note'] ?? ''));
$dp       = (float) ($proforma['dp'] ?? 0);
$nama_bank   = 'BCA';
$no_rekening = '4720555889';
$atas_nama   = 'Vinorious Sukses Komputindo PT';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proforma Invoice - <?= esc($invoice) ?></title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 13px;
            color: #222;
            background-color: #f1f5f9;
            padding: 20px;
        }

        .toolbar {
            max-width: 820px;
            margin: 0 auto 15px auto;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            border-radius: 4px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-print {
            background-color: #254e7c;
            color: #fff;
        }

        .btn-print:hover {
            background-color: #1b3b5e;
        }

        .btn-close {
            background-color: #64748b;
            color: #fff;
        }

        .btn-close:hover {
            background-color: #475569;
        }

        .invoice-box {
            max-width: 820px;
            margin: 0 auto;
            background: #fff;
            padding: 32px 36px;
            border-radius: 6px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #254e7c;
            padding-bottom: 16px;
            margin-bottom: 20px;
        }

        .company-info h1 {
            font-size: 20px;
            color: #254e7c;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .company-info p {
            font-size: 12px;
            color: #555;
            line-height: 1.5;
        }

        .doc-title {
            text-align: right;
        }

        .doc-title h2 {
            font-size: 22px;
            color: #254e7c;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .doc-title .badge-proforma {
            display: inline-block;
            margin-top: 4px;
            padding: 3px 8px;
            font-size: 11px;
            font-weight: 600;
            color: #92400e;
            background-color: #fef3c7;
            border: 1px solid #f59e0b;
            border-radius: 3px;
        }

        .meta-section {
            display: flex;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 22px;
        }

        .customer-box {
            width: 55%;
        }

        .customer-box h4 {
            font-size: 11px;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 5px;
            letter-spacing: 0.5px;
        }

        .customer-box .cust-name {
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 3px;
        }

        .customer-box .cust-address {
            font-size: 12.5px;
            color: #444;
            line-height: 1.45;
            white-space: pre-line;
        }

        .invoice-meta {
            width: 40%;
        }

        .invoice-meta table {
            width: 100%;
            border-collapse: collapse;
        }

        .invoice-meta td {
            padding: 4px 0;
            font-size: 12.5px;
        }

        .invoice-meta td:first-child {
            color: #64748b;
            width: 42%;
        }

        .invoice-meta td:last-child {
            font-weight: 600;
            text-align: right;
        }

        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }

        table.items-table th {
            background-color: #254e7c;
            color: #fff;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            padding: 9px 10px;
            border: 1px solid #254e7c;
        }

        table.items-table td {
            padding: 8px 10px;
            border: 1px solid #cbd5e1;
            vertical-align: top;
        }

        table.items-table tbody tr:nth-child(even) {
            background-color: #f8fafc;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .text-left {
            text-align: left;
        }

        .font-bold {
            font-weight: 700;
        }

        .bottom-section {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 24px;
            margin-top: 10px;
        }

        .left-column {
            width: 54%;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .notes-box {
            width: 100%;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 10px 12px;
            font-size: 12px;
            line-height: 1.5;
        }

        .notes-box strong {
            display: block;
            margin-bottom: 4px;
            color: #334155;
        }

        .totals-box {
            width: 42%;
        }

        .totals-box table {
            width: 100%;
            border-collapse: collapse;
        }

        .totals-box td {
            padding: 6px 8px;
            font-size: 13px;
            border-bottom: 1px solid #e2e8f0;
        }

        .totals-box tr.grand-total td {
            font-weight: 700;
            color: #1e293b;
        }

        .totals-box tr.sisa-bayar td {
            font-weight: 700;
            font-size: 14px;
            background-color: #eff6ff;
            color: #1e3a8a;
            border-top: 2px solid #254e7c;
            border-bottom: 2px solid #254e7c;
        }

        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 42px;
            padding: 0 20px;
        }

        .sig-col {
            width: 200px;
            text-align: center;
            font-size: 12.5px;
        }

        .sig-space {
            height: 65px;
        }

        .sig-line {
            border-top: 1px solid #334155;
            padding-top: 5px;
            font-weight: 600;
        }

        .empty-alert {
            text-align: center;
            padding: 30px;
            color: #b91c1c;
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 4px;
        }

        @page {
            size: A4 portrait;
            margin: 12mm;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
            }

            .no-print {
                display: none !important;
            }

            .invoice-box {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
                border-radius: 0;
            }

            table.items-table th {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;

                .payment-box {
                    -webkit-print-color-adjust: exact;
                    print-color-adjust: exact;
                }
            }


            .totals-box tr.sisa-bayar td,
            .doc-title .badge-proforma {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>

    <div class="toolbar no-print">
        <button type="button" class="btn btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
        <button type="button" class="btn btn-close" onclick="selesaiDanTutup()">Selesai & Tutup</button>
    </div>

    <div class="invoice-box">
        <?php if (empty($items)): ?>
            <div class="empty-alert">
                Data item Proforma Invoice tidak ditemukan. Silakan kembali ke halaman transaksi dan tambahkan item ke keranjang terlebih dahulu.
            </div>
        <?php else: ?>
            <!-- Header Perusahaan & Judul Dokumen -->
            <div class="header">
                <div class="company-info">
                    <h1>VINORIOUS COMPUTER</h1>
                    <p>
                        Jl. Semampir Barat 8 No.25, Sukolilo - Surabaya<br>
                        www.vskomputer.com
                    </p>
                </div>
                <div class="doc-title">
                    <h2>Proforma Invoice</h2>
                    <span class="badge-proforma">TAGIHAN SEMENTARA / PENAWARAN</span>
                </div>
            </div>

            <!-- Info Customer & Detail Nomor Invoice -->
            <div class="meta-section">
                <div class="customer-box">
                    <h4>Kepada Yth:</h4>
                    <div class="cust-name"><?= esc($nama) ?></div>
                    <div class="cust-address"><?= esc($alamat) ?></div>
                </div>
                <div class="invoice-meta">
                    <table>
                        <tr>
                            <td>No. Proforma</td>
                            <td>:</td>
                            <td><?= esc($invoice) ?></td>
                        </tr>
                        <tr>
                            <td>Tanggal</td>
                            <td>:</td>
                            <td><?= esc($tanggal) ?></td>
                        </tr>
                        <tr>
                            <td>Status</td>
                            <td>:</td>
                            <td><?= $dp > 0 ? 'Sudah DP / Belum Lunas' : 'Menunggu Pembayaran' ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Tabel Daftar Barang -->
            <table class="items-table">
                <thead>
                    <tr>
                        <th width="6%" class="text-center">No</th>
                        <th class="text-left">Nama Barang</th>
                        <th width="10%" class="text-center">Qty</th>
                        <th width="20%" class="text-right">Harga Satuan</th>
                        <th width="22%" class="text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $grandTotal = 0;
                    foreach ($items as $idx => $item):
                        $qty      = (int) ($item['qty'] ?? 0);
                        $harga    = (float) ($item['harga'] ?? 0);
                        $subtotal = $qty * $harga;
                        $grandTotal += $subtotal;
                    ?>
                        <tr>
                            <td class="text-center"><?= $idx + 1 ?></td>
                            <td><?= esc($item['nama_barang'] ?? '-') ?></td>
                            <td class="text-center"><?= $qty ?></td>
                            <td class="text-right">Rp <?= number_format($harga, 0, ',', '.') ?></td>
                            <td class="text-right font-bold">Rp <?= number_format($subtotal, 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php $sisaBayar = max(0, $grandTotal - $dp); ?>

            <!-- Catatan, Informasi Transfer Rekening & Ringkasan Nominal -->
            <div class="bottom-section">
                <!-- === PERUBAHAN & TAMBAHAN: Pembungkus kolom kiri (.left-column) === -->
                <div class="left-column">
                    <div class="notes-box">
                        <strong>Catatan:</strong>
                        <?php if ($note !== ''): ?>
                            <p style="margin-bottom: 6px; white-space: pre-line;"><?= "(" . esc($note) . ")" ?></p>
                        <?php endif; ?>
                        <p style="color: #64748b; font-size: 11.5px;">
                            * Dokumen ini merupakan Proforma Invoice (tagihan sementara) dan bukan bukti pelunasan resmi.<br>
                            * Barang yang sudah dipesan dengan DP tidak dapat dibatalkan sepihak.
                        </p>
                    </div>

                    <!-- === TAMBAHAN: Kotak Informasi Transfer Rekening === -->
                    <div class="payment-box">
                        <div class="payment-title">Informasi Pembayaran / Transfer</div>
                        <table>
                            <tr>
                                <td>Bank</td>
                                <td>: <strong><?= esc($nama_bank) ?></strong></td>
                            </tr>
                            <tr>
                                <td>No. Rekening</td>
                                <td>: <strong><?= esc($no_rekening) ?></strong></td>
                            </tr>
                            <tr>
                                <td>Atas Nama</td>
                                <td>: <strong><?= esc($atas_nama) ?></strong></td>
                            </tr>
                        </table>
                    </div>
                    <!-- === AKHIR TAMBAHAN === -->
                </div>
                <!-- === AKHIR PERUBAHAN & TAMBAHAN === -->

                <div class="totals-box">
                    <table>
                        <tr class="grand-total">
                            <td>Total Tagihan</td>
                            <td class="text-right">Rp <?= number_format($grandTotal, 0, ',', '.') ?></td>
                        </tr>
                        <tr>
                            <td>DP (Uang Muka)</td>
                            <td class="text-right">Rp <?= number_format($dp, 0, ',', '.') ?></td>
                        </tr>
                        <tr class="sisa-bayar">
                            <td>Sisa Pembayaran</td>
                            <td class="text-right">Rp <?= number_format($sisaBayar, 0, ',', '.') ?></td>
                        </tr>
                    </table>
                </div>
            </div>

            <!-- Kolom Tanda Tangan -->
            <div class="signatures">
                <div class="sig-col">
                    <div>Penerima / Customer,</div>
                    <div class="sig-space"></div>
                    <div class="sig-line"><?= esc($nama !== '-' ? $nama : '( .......................... )') ?></div>
                </div>
                <div class="sig-col">
                    <div>Hormat Kami,</div>
                    <div class="sig-space"></div>
                    <div class="sig-line">Vinorious Computer</div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($items)): ?>
        <script>
            window.addEventListener('load', function() {
                setTimeout(function() {
                    window.print();
                }, 300);
            });
        </script>
    <?php endif; ?>
</body>

</html>

<?php if (!empty($items)): ?>
    <script>
        function hapusStorageProforma() {
            // Hapus keranjang & semua data localStorage khusus Proforma
            // (Memakai filter agar status cetak di halaman Live Order tidak ikut terhapus)
            localStorage.removeItem('vsk_proforma_cart');
            Object.keys(localStorage).forEach(function(key) {
                if (key.toLowerCase().includes('proforma')) {
                    localStorage.removeItem(key);
                }
            });
        }

        // Dipanggil saat tombol "Selesai & Tutup" diklik
        function selesaiDanTutup() {
            hapusStorageProforma();
            window.close();
        }

        // Otomatis hapus juga saat tab print ditutup lewat tombol [X] browser
        window.addEventListener('beforeunload', function() {
            hapusStorageProforma();
        });

        window.addEventListener('load', function() {
            setTimeout(function() {
                window.print();
            }, 300);
        });
    </script>
<?php endif; ?>