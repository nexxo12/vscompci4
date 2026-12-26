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
    <div id="preloader">
        <div id="status">
            <div class="spinner"></div>
        </div>
    </div>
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
                            <div class="col-md-4">
                                <div class="card m-b-30 h-100 border-left-primary">
                                    <div class="card-body">
                                        <h5 class="mt-0">GD-UTAMA — Gudang Utama</h5>
                                        <div class="row">
                                            <div class="col-4"><small>Total SKU Aktif</small>
                                                <h5><?= (int) ($summary[1]['TOTAL_SKU'] ?? 0); ?></h5>
                                            </div>
                                            <div class="col-4"><small>Total Unit Fisik</small>
                                                <h5><?= (int) ($summary[1]['TOTAL_UNIT'] ?? 0); ?></h5>
                                            </div>
                                            <div class="col-4"><small>Total Valuasi Modal</small>
                                                <h5><?= esc($formatRupiah($summary[1]['TOTAL_VALUASI'] ?? 0)); ?></h5>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card m-b-30 h-100 border-left-warning">
                                    <div class="card-body">
                                        <h5 class="mt-0 text-warning">GD-RETUR — Gudang Retur</h5>
                                        <div class="row">
                                            <div class="col-4"><small>Total SKU Retur</small>
                                                <h5><?= (int) ($summary[2]['TOTAL_SKU'] ?? 0); ?></h5>
                                            </div>
                                            <div class="col-4"><small>Total Unit Karantina/RMA</small>
                                                <h5><?= (int) ($summary[2]['TOTAL_UNIT'] ?? 0); ?></h5>
                                            </div>
                                            <div class="col-4"><small>Total Nilai Modal Retur</small>
                                                <h5 class="text-warning"><?= esc($formatRupiah($summary[2]['TOTAL_VALUASI'] ?? 0)); ?></h5>
                                            </div>
                                        </div>
                                        <div class="text-right mt-3">
                                            <button type="button" class="btn btn-primary btn-sm" id="btn-detail-gudang-retur" style="font-size: 11px; padding: 2px 8px; white-space: nowrap;">Lihat Detail &gt;&gt;</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card m-b-30 h-100 border-left-info">
                                    <div class="card-body">
                                        <h5 class="mt-0 text-info">GD-INVENTARIS — Gudang Inventaris</h5>
                                        <div class="row">
                                            <div class="col-4"><small>Total SKU</small>
                                                <h5><?= (int) ($summary[3]['TOTAL_SKU'] ?? 0); ?></h5>
                                            </div>
                                            <div class="col-4"><small>Total Unit Aktif</small>
                                                <h5><?= (int) ($summary[3]['TOTAL_UNIT'] ?? 0); ?></h5>
                                            </div>
                                            <div class="col-4"><small>Total Nilai Perolehan</small>
                                                <h5 class="text-info"><?= esc($formatRupiah($summary[3]['TOTAL_VALUASI'] ?? 0)); ?></h5>
                                            </div>
                                        </div>
                                        <?php if (strtolower(trim((string) session()->get('LEVEL'))) === 'super'): ?>
                                            <div class="mt-2"><small>Estimasi Total Nilai Buku</small>
                                                <h5 class="text-info"><?= esc($formatRupiah($summary[3]['TOTAL_NILAI_BUKU'] ?? 0)); ?></h5>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <br>
                        <div class="card m-b-30">
                            <div class="card-body">
                                <ul class="nav nav-tabs" role="tablist">
                                    <li class="nav-item">
                                        <a class="nav-link active" data-toggle="tab" href="#tab-stok-gudang" role="tab">Stok per Gudang</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-toggle="tab" href="#tab-riwayat-mutasi" role="tab">Riwayat Mutasi Gudang</a>
                                    </li>
                                    <li class="nav-item">
                                        <a class="nav-link" data-toggle="tab" href="#tab-daftar-aset" role="tab">Daftar Aset Inventaris</a>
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
                                                <thead>
                                                    <tr>
                                                        <th>Kode Barang</th>
                                                        <th>Nama Barang</th>
                                                        <th>Kategori</th>
                                                        <th>Gudang</th>
                                                        <th>Stok</th>
                                                        <th>Satuan</th>
                                                        <th>Harga Modal</th>
                                                        <th>Total Valuasi</th>
                                                    </tr>
                                                </thead>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="tab-pane" id="tab-riwayat-mutasi" role="tabpanel">
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-striped w-100" id="tbl-riwayat-mutasi">
                                                <thead>
                                                    <tr>
                                                        <th>No. Mutasi</th>
                                                        <th>Tanggal</th>
                                                        <th>Barang</th>
                                                        <th>Asal</th>
                                                        <th>Tujuan</th>
                                                        <th>Qty</th>
                                                        <th>Ref. Transaksi</th>
                                                        <th>Keterangan</th>
                                                    </tr>
                                                </thead>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="tab-pane" id="tab-daftar-aset" role="tabpanel">
                                        <div class="form-row mb-3">
                                            <div class="col-md-2"><input class="form-control" id="filter-aset-kategori" placeholder="Kategori"></div>
                                            <div class="col-md-2"><input class="form-control" id="filter-aset-lokasi" placeholder="Lokasi"></div>
                                            <div class="col-md-2"><select class="form-control" id="filter-aset-kondisi">
                                                    <option value="">Semua Kondisi</option>
                                                    <option>BAIK</option>
                                                    <option>RUSAK_RINGAN</option>
                                                    <option>RUSAK_BERAT</option>
                                                    <option>HILANG</option>
                                                    <option>DIJUAL_DIHAPUS</option>
                                                </select></div>
                                            <div class="col-md-2"><select class="form-control" id="filter-aset-status">
                                                    <option value="">Semua Status</option>
                                                    <option>AKTIF</option>
                                                    <option>DISPOSED</option>
                                                </select></div>
                                            <?php if (strtolower(trim((string) session()->get('LEVEL'))) === 'super'): ?>
                                                <div class="col-md-4 text-right"><button type="button" class="btn btn-primary" id="btn-saldo-awal-aset">+ Input Saldo Awal Aset</button></div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-striped w-100" id="tbl-daftar-aset" data-role="<?= esc(strtolower(trim((string) session()->get('LEVEL'))) === 'super' ? 'super' : 'kasir'); ?>">
                                                <thead>
                                                    <tr>
                                                        <th>Kode Aset</th>
                                                        <th>Nama Aset</th>
                                                        <th>Kategori</th>
                                                        <th>SN</th>
                                                        <th>Tgl Perolehan</th>
                                                        <th>Lokasi &amp; PIC</th>
                                                        <th>Kondisi</th>
                                                        <th>Harga Perolehan</th>
                                                        <th>Akum. Penyusutan</th>
                                                        <th>Nilai Buku</th>
                                                        <th>Status</th>
                                                        <th>Aksi</th>
                                                    </tr>
                                                </thead>
                                            </table>
                                        </div>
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

    <div class="modal fade" id="modal-edit-aset" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="form-edit-aset">
                    <input type="hidden" name="id" id="edit-aset-id">
                    <div class="modal-header">
                        <h5 class="modal-title">Edit Detail Aset</h5><button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="form-row">
                            <div class="form-group col-md-6"><label>Lokasi Penempatan</label><input class="form-control" name="lokasi" id="edit-aset-lokasi"></div>
                            <div class="form-group col-md-6"><label>PIC Pengguna</label><input class="form-control" name="pic" id="edit-aset-pic"></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6"><label>Serial Number</label><input class="form-control" name="serial" id="edit-aset-serial"></div>
                            <div class="form-group col-md-6"><label>Kondisi</label><select class="form-control" name="kondisi" id="edit-aset-kondisi">
                                    <option>BAIK</option>
                                    <option>RUSAK_RINGAN</option>
                                    <option>RUSAK_BERAT</option>
                                    <option>HILANG</option>
                                    <option>DIJUAL_DIHAPUS</option>
                                </select></div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-6"><label>Masa Manfaat (Bulan)</label><input class="form-control" type="number" min="0" name="masa_manfaat" id="edit-aset-masa"></div>
                            <div class="form-group col-md-6"><label>Nilai Residu</label><input class="form-control" type="number" min="0" name="nilai_residu" id="edit-aset-residu"></div>
                        </div>
                        <div class="form-group"><label>Keterangan</label><textarea class="form-control" name="keterangan" id="edit-aset-keterangan"></textarea></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
                </form>
            </div>
        </div>
    </div>
    <?php if (strtolower(trim((string) session()->get('LEVEL'))) === 'super'): ?>
        <div class="modal fade" id="modal-saldo-awal-aset" tabindex="-1" role="dialog">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form id="form-saldo-awal-aset">
                        <div class="modal-header">
                            <h5 class="modal-title">Input Saldo Awal Aset</h5><button type="button" class="close" data-dismiss="modal">&times;</button>
                        </div>
                        <div class="modal-body">
                            <div class="form-group"><label>Barang</label><select class="form-control" name="id_barang" id="saldo-aset-barang" required></select></div>
                            <div class="form-row">
                                <div class="form-group col-md-6"><label>Jumlah</label><input class="form-control" type="number" min="1" name="qty" required></div>
                                <div class="form-group col-md-6"><label>Tanggal Perolehan</label><input class="form-control" type="date" name="tanggal_perolehan" value="<?= esc(date('Y-m-d')); ?>" required></div>
                            </div>
                            <div class="form-group"><label>Harga Perolehan</label><input class="form-control" type="number" min="0" name="harga_perolehan" value="0"></div>
                            <div class="form-row">
                                <div class="form-group col-md-6"><label>Lokasi</label><input class="form-control" name="lokasi"></div>
                                <div class="form-group col-md-6"><label>PIC</label><input class="form-control" name="pic"></div>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Simpan</button></div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <?= view('master/modalDaftarBarang', ['modalId' => 'modal-barang-retur', 'tableId' => 'tbl-barang-retur']) ?>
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
                                <option value="utama_ke_inventaris">Pemakaian Internal: Gudang Utama → Gudang Inventaris</option>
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