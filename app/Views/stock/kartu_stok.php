<?php
/**
 * @var string $tittle
 * @var array $ledger
 * @var array $warehouses
 * @var array $movementTypes
 * @var array $filters
 * @var string|null $filterError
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
                                        <a href="/stock-opname" class="btn btn-outline-primary">Stock Opname</a>
                                    </div>
                                    <h4 class="page-title">Kartu Stok</h4>
                                </div>
                            </div>
                        </div>

                        <?php if ($filterError) : ?>
                            <div class="alert alert-danger"><?= esc($filterError); ?></div>
                        <?php endif; ?>

                        <div class="card m-b-30">
                            <div class="card-body">
                                <form method="get" action="/kartu-stok" class="form-row align-items-end mb-3">
                                    <div class="form-group col-md-2">
                                        <label for="filter-gudang">Gudang</label>
                                        <select id="filter-gudang" name="gudang" class="form-control">
                                            <option value="">Semua gudang</option>
                                            <?php foreach ($warehouses as $warehouse) : ?>
                                                <option value="<?= (int) $warehouse['ID_GUDANG']; ?>" <?= $filters['gudang'] === (string) $warehouse['ID_GUDANG'] ? 'selected' : ''; ?>>
                                                    <?= esc($warehouse['NAMA_GUDANG']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group col-md-2">
                                        <label for="filter-jenis">Jenis mutasi</label>
                                        <select id="filter-jenis" name="jenis" class="form-control">
                                            <option value="">Semua jenis</option>
                                            <?php foreach ($movementTypes as $movementType) : ?>
                                                <option value="<?= esc($movementType); ?>" <?= $filters['jenis'] === $movementType ? 'selected' : ''; ?>>
                                                    <?= esc(str_replace('_', ' ', $movementType)); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group col-md-2">
                                        <label for="filter-mulai">Dari tanggal</label>
                                        <input id="filter-mulai" class="form-control" type="date" name="mulai" value="<?= esc($filters['mulai']); ?>">
                                    </div>
                                    <div class="form-group col-md-2">
                                        <label for="filter-sampai">Sampai tanggal</label>
                                        <input id="filter-sampai" class="form-control" type="date" name="sampai" value="<?= esc($filters['sampai']); ?>">
                                    </div>
                                    <div class="form-group col-md-3">
                                        <label for="filter-barang">Barang</label>
                                        <input id="filter-barang" class="form-control" type="search" name="barang" value="<?= esc($filters['barang']); ?>" placeholder="Kode atau nama barang">
                                    </div>
                                    <div class="form-group col-md-1">
                                        <button class="btn btn-primary btn-block" type="submit">Filter</button>
                                    </div>
                                </form>

                                <p class="text-muted">Menampilkan maksimal 500 transaksi terbaru sesuai filter.</p>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped">
                                        <thead>
                                            <tr>
                                                <th>Tanggal</th><th>Barang</th><th>Gudang</th><th>Jenis</th>
                                                <th>Referensi</th><th>Stok Awal</th><th>Masuk</th><th>Keluar</th>
                                                <th>Stok Akhir</th><th>Harga Modal</th><th>Keterangan</th><th>Petugas</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (empty($ledger)) : ?>
                                                <tr><td colspan="12" class="text-center">Belum ada transaksi kartu stok.</td></tr>
                                            <?php else : ?>
                                                <?php foreach ($ledger as $row) : ?>
                                                    <tr>
                                                        <td><?= esc($row['TANGGAL']); ?></td>
                                                        <td><?= esc($row['ID_BARANG'] . ' - ' . ($row['NAMA_BARANG'] ?? '')); ?></td>
                                                        <td><?= esc($row['NAMA_GUDANG'] ?? $row['ID_GUDANG']); ?></td>
                                                        <td><span class="badge badge-info"><?= esc(str_replace('_', ' ', $row['JENIS_MUTASI'])); ?></span></td>
                                                        <td><?= esc($row['REF_NO'] ?? '-'); ?></td>
                                                        <td class="text-right"><?= (int) $row['STOK_AWAL']; ?></td>
                                                        <td class="text-right text-success"><?= (int) $row['QTY_MASUK']; ?></td>
                                                        <td class="text-right text-danger"><?= (int) $row['QTY_KELUAR']; ?></td>
                                                        <td class="text-right font-weight-bold"><?= (int) $row['STOK_AKHIR']; ?></td>
                                                        <td class="text-right">Rp <?= number_format((float) $row['HARGA_MODAL'], 0, ',', '.'); ?></td>
                                                        <td><?= esc($row['KETERANGAN'] ?? '-'); ?></td>
                                                        <td><?= esc($row['NAMA_LOGIN'] ?? '-'); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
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
