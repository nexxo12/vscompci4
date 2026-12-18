<?php
/**
 * @var string $tittle
 * @var array $opnames
 */
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($tittle); ?></title>
    <?= $this->include('layout/header_head'); ?>
</head>
<body class="fixed-left">
    <div id="preloader"><div id="status"><div class="spinner"></div></div></div>
    <div id="wrapper">
        <?= $this->include('layout/sidebar_left'); ?>
        <div class="content-page">
            <div class="content">
                <?= $this->include('layout/header'); ?>
                <div class="page-content-wrapper">
                    <div class="container-fluid">
                        <div class="row">
                            <div class="col-sm-12">
                                <div class="page-title-box">
                                    <div class="btn-group float-right">
                                        <a href="/kartu-stok" class="btn btn-outline-secondary mr-2">Kartu Stok</a>
                                        <a href="/stock-opname/buat" class="btn btn-primary">Buat Stock Opname</a>
                                    </div>
                                    <h4 class="page-title">Stock Opname</h4>
                                </div>
                            </div>
                        </div>

                        <?php if (session()->getFlashdata('success')) : ?>
                            <div class="alert alert-success"><?= esc(session()->getFlashdata('success')); ?></div>
                        <?php endif; ?>
                        <?php if (session()->getFlashdata('error')) : ?>
                            <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')); ?></div>
                        <?php endif; ?>

                        <div class="card m-b-30">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                        <thead>
                                            <tr>
                                                <th>No. Opname</th><th>Tanggal</th><th>Gudang</th><th>Status</th>
                                                <th>Total Item</th><th>Selisih Qty</th><th>Nilai Selisih</th>
                                                <th>Pembuat</th><th>Catatan</th><th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($opnames)) : ?>
                                                <tr><td colspan="10" class="text-center">Belum ada stock opname.</td></tr>
                                            <?php else : ?>
                                                <?php foreach ($opnames as $opname) : ?>
                                                    <?php
                                                    $statusClass = $opname['STATUS_OPNAME'] === 'APPROVED'
                                                        ? 'success'
                                                        : ($opname['STATUS_OPNAME'] === 'REJECTED' ? 'danger' : 'warning');
                                                    ?>
                                                    <tr>
                                                        <td><?= esc($opname['NO_OPNAME']); ?></td>
                                                        <td><?= esc($opname['TANGGAL_OPNAME']); ?></td>
                                                        <td><?= esc($opname['NAMA_GUDANG'] ?? $opname['ID_GUDANG']); ?></td>
                                                        <td><span class="badge badge-<?= $statusClass; ?>"><?= esc($opname['STATUS_OPNAME']); ?></span></td>
                                                        <td class="text-right"><?= (int) $opname['TOTAL_ITEM']; ?></td>
                                                        <td class="text-right"><?= (int) $opname['TOTAL_SELISIH_QTY']; ?></td>
                                                        <td class="text-right">Rp <?= number_format((float) $opname['TOTAL_SELISIH_NILAI'], 0, ',', '.'); ?></td>
                                                        <td><?= esc($opname['NAMA_PEMBUAT'] ?? '-'); ?></td>
                                                        <td><?= esc($opname['CATATAN'] ?? '-'); ?></td>
                                                        <td><a class="btn btn-sm btn-info" href="/stock-opname/<?= (int) $opname['ID_OPNAME']; ?>">Detail</a></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <p class="text-muted mb-0">Menampilkan maksimal 200 stock opname terbaru.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?= $this->include('layout/footerc'); ?>
        </div>
    </div>
    <?= $this->include('layout/footer_js'); ?>
</body>
</html>
