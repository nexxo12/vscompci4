<?php
/**
 * @var string $tittle
 * @var array $opname
 * @var array $details
 */
$formatMoney = static function ($amount): string {
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
};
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
                                        <a href="/stock-opname" class="btn btn-outline-secondary">Daftar Opname</a>
                                    </div>
                                    <h4 class="page-title">Stock Opname: <?= esc($opname['NO_OPNAME']); ?></h4>
                                </div>
                            </div>
                        </div>

                        <?php if (session()->getFlashdata('success')) : ?>
                            <div class="alert alert-success"><?= esc(session()->getFlashdata('success')); ?></div>
                        <?php endif; ?>
                        <?php if (session()->getFlashdata('error')) : ?>
                            <div class="alert alert-danger"><?= esc(session()->getFlashdata('error')); ?></div>
                        <?php endif; ?>

                        <?php
                        $statusClass = $opname['STATUS_OPNAME'] === 'APPROVED'
                            ? 'success'
                            : ($opname['STATUS_OPNAME'] === 'REJECTED' ? 'danger' : 'warning');
                        ?>
                        <div class="card m-b-30">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3"><strong>Tanggal:</strong> <?= esc($opname['TANGGAL_OPNAME']); ?></div>
                                    <div class="col-md-3"><strong>Gudang:</strong> <?= esc($opname['NAMA_GUDANG'] ?? $opname['ID_GUDANG']); ?></div>
                                    <div class="col-md-3"><strong>Status:</strong> <span class="badge badge-<?= $statusClass; ?>"><?= esc($opname['STATUS_OPNAME']); ?></span></div>
                                    <div class="col-md-3"><strong>Pembuat:</strong> <?= esc($opname['NAMA_PEMBUAT'] ?? '-'); ?></div>
                                </div>
                                <div class="row mt-2">
                                    <div class="col-md-3"><strong>Total barang:</strong> <?= (int) $opname['TOTAL_ITEM']; ?></div>
                                    <div class="col-md-3"><strong>Total selisih qty:</strong> <?= (int) $opname['TOTAL_SELISIH_QTY']; ?></div>
                                    <div class="col-md-3"><strong>Nilai selisih:</strong> <?= esc($formatMoney($opname['TOTAL_SELISIH_NILAI'])); ?></div>
                                    <div class="col-md-3"><strong>Catatan:</strong> <?= esc($opname['CATATAN'] ?? '-'); ?></div>
                                </div>
                                <?php if ($opname['APPROVED_AT']) : ?>
                                    <div class="mt-2"><strong>Diproses:</strong> <?= esc($opname['APPROVED_AT']); ?> oleh <?= esc($opname['NAMA_PENYETUJU'] ?? '-'); ?></div>
                                <?php endif; ?>
                                <?php if ($opname['STATUS_OPNAME'] === 'DRAFT') : ?>
                                    <div class="mt-3">
                                        <form method="post" action="/stock-opname/<?= (int) $opname['ID_OPNAME']; ?>/approve" class="d-inline" onsubmit="return confirm('Setujui opname dan terapkan penyesuaian stok?');">
                                            <?= csrf_field(); ?>
                                            <button class="btn btn-success" type="submit">Setujui &amp; Terapkan Stok</button>
                                        </form>
                                        <form method="post" action="/stock-opname/<?= (int) $opname['ID_OPNAME']; ?>/reject" class="d-inline" onsubmit="return confirm('Tolak stock opname ini?');">
                                            <?= csrf_field(); ?>
                                            <button class="btn btn-danger" type="submit">Tolak</button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="card m-b-30">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                        <thead>
                                            <tr><th>Kode</th><th>Nama Barang</th><th>Stok Sistem</th><th>Stok Fisik</th><th>Selisih</th><th>Harga Modal</th><th>Nilai Selisih</th><th>Alasan</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($details as $detail) : ?>
                                                <tr>
                                                    <td><?= esc($detail['ID_BARANG']); ?></td>
                                                    <td><?= esc($detail['NAMA_BARANG'] ?? 'Barang tidak aktif'); ?></td>
                                                    <td class="text-right"><?= (int) $detail['STOK_SISTEM']; ?></td>
                                                    <td class="text-right"><?= (int) $detail['STOK_FISIK']; ?></td>
                                                    <td class="text-right <?= (int) $detail['SELISIH'] < 0 ? 'text-danger' : 'text-success'; ?>"><?= (int) $detail['SELISIH']; ?></td>
                                                    <td class="text-right"><?= esc($formatMoney($detail['HARGA_MODAL'])); ?></td>
                                                    <td class="text-right"><?= esc($formatMoney($detail['NILAI_SELISIH'])); ?></td>
                                                    <td><?= esc($detail['ALASAN'] ?? '-'); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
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
