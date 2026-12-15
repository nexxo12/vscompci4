<?php
/**
 * @var string $tittle
 * @var array $summary
 * @var array $warehouses
 */
$formatRupiah = static function ($amount): string {
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
};
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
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
                                        <ol class="breadcrumb hide-phone p-0 m-0">
                                            <li class="breadcrumb-item"><a href="/">VSKomputer</a></li>
                                            <li class="breadcrumb-item active">Master Gudang</li>
                                        </ol>
                                    </div>
                                    <h4 class="page-title">Master Gudang</h4>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="card m-b-30 border-left-primary">
                                    <div class="card-body">
                                        <h5 class="mt-0">GD-UTAMA — Gudang Utama</h5>
                                        <div class="row">
                                            <div class="col-4"><small>Total SKU Aktif</small><h5><?= (int) ($summary[1]['TOTAL_SKU'] ?? 0); ?></h5></div>
                                            <div class="col-4"><small>Total Unit Fisik</small><h5><?= (int) ($summary[1]['TOTAL_UNIT'] ?? 0); ?></h5></div>
                                            <div class="col-4"><small>Total Valuasi Modal</small><h5><?= esc($formatRupiah($summary[1]['TOTAL_VALUASI'] ?? 0)); ?></h5></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card m-b-30 border-left-warning">
                                    <div class="card-body">
                                        <h5 class="mt-0 text-warning">GD-RETUR — Gudang Retur</h5>
                                        <div class="row">
                                            <div class="col-4"><small>Total SKU Retur</small><h5><?= (int) ($summary[2]['TOTAL_SKU'] ?? 0); ?></h5></div>
                                            <div class="col-4"><small>Total Unit Karantina/RMA</small><h5><?= (int) ($summary[2]['TOTAL_UNIT'] ?? 0); ?></h5></div>
                                            <div class="col-4"><small>Total Nilai Modal Retur</small><h5 class="text-warning"><?= esc($formatRupiah($summary[2]['TOTAL_VALUASI'] ?? 0)); ?></h5></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card m-b-30">
                            <div class="card-body">
                                <ul class="nav nav-tabs" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active" data-toggle="tab" href="#tab-stok-gudang" role="tab">Stok per Gudang</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-toggle="tab" href="#tab-riwayat-mutasi" role="tab">Riwayat Mutasi Gudang</a>
                                    </li>
                                </ul>
                                <div class="tab-content p-3">
                                    <div class="tab-pane active" id="tab-stok-gudang" role="tabpanel">
                                        <div class="form-row align-items-center mb-3">
                                            <div class="col-md-4">
                                                <select class="form-control" id="filter-gudang">
                                                    <option value="">Semua Gudang</option>
                                                    <?php foreach ($warehouses as $warehouse) : ?>
                                                        <option value="<?= (int) $warehouse['ID_GUDANG']; ?>"><?= esc($warehouse['NAMA_GUDANG']); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col text-right">
                                                <button type="button" class="btn btn-outline-secondary mr-2" id="btn-sinkronisasi-stok-gudang">
                                                    <i class="mdi mdi-sync"></i> Sinkronisasi Semua Master Barang
                                                </button>
                                                <button type="button" class="btn btn-primary" id="btn-mutasi-gudang">+ Mutasi / Input Retur</button>
                                            </div>
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-striped w-100" id="tbl-stok-gudang">
                                                <thead><tr>
                                                    <th>Kode Barang</th><th>Nama Barang</th><th>Kategori</th><th>Gudang</th>
                                                    <th>Stok</th><th>Satuan</th><th>Harga Modal</th><th>Total Valuasi</th>
                                                </tr></thead>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="tab-pane" id="tab-riwayat-mutasi" role="tabpanel">
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-striped w-100" id="tbl-riwayat-mutasi">
                                                <thead><tr>
                                                    <th>No. Mutasi</th><th>Tanggal</th><th>Barang</th><th>Asal</th>
                                                    <th>Tujuan</th><th>Qty</th><th>Ref. Transaksi</th><th>Keterangan</th>
                                                </tr></thead>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?= $this->include('layout/footerc'); ?>
        </div>
    </div>

    <div class="modal fade" id="modal-mutasi-gudang" tabindex="-1" role="dialog" aria-labelledby="modal-mutasi-gudang-title" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <form id="form-mutasi-gudang">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modal-mutasi-gudang-title">Mutasi &amp; Stok Gudang</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="jenis-proses-gudang">Jenis Proses</label>
                            <select class="form-control" id="jenis-proses-gudang" name="jenis_proses" required>
                                <option value="">-- Pilih Jenis Proses --</option>
                                <option value="utama_ke_retur">Transfer Gudang Utama → Gudang Retur</option>
                                <option value="retur_ke_utama">Transfer Gudang Retur → Gudang Utama</option>
                                <option value="customer_ke_retur">Retur Masuk dari Customer → Gudang Retur</option>
                                <option value="klaim_supplier">Klaim Supplier Selesai / Potong Nota ← Gudang Retur</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="barang-mutasi-gudang">Barang</label>
                            <select class="form-control" id="barang-mutasi-gudang" name="id_barang" required></select>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label for="tanggal-mutasi-gudang">Tanggal Mutasi</label>
                                <input class="form-control" type="date" id="tanggal-mutasi-gudang" name="tanggal_mutasi" value="<?= esc(date('Y-m-d')); ?>" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label for="qty-mutasi-gudang">Qty</label>
                                <input class="form-control" type="number" id="qty-mutasi-gudang" name="qty" min="1" step="1" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="ref-mutasi-gudang">Ref. Transaksi / Invoice / RMA</label>
                            <input class="form-control" type="text" id="ref-mutasi-gudang" name="ref_transaksi" maxlength="100">
                        </div>
                        <div class="form-group">
                            <label for="keterangan-mutasi-gudang">Keterangan</label>
                            <textarea class="form-control" id="keterangan-mutasi-gudang" name="keterangan" maxlength="255" rows="2"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="simpan-mutasi-gudang">Simpan Mutasi</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?= $this->include('layout/footer_js'); ?>
</body>
</html>
