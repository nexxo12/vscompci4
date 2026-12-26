<!DOCTYPE html>
<html>
<?php
/**
 * @var string $tittle
 * @var string $tanggal_default
 * @var array $auto
 */
?>

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=0, minimal-ui">
    <title><?= $tittle; ?></title>
    <meta content="Admin Dashboard" name="description" />
    <meta content="Mannatthemes" name="author" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <?= $this->include('layout/header_head'); ?>

</head>


<body class="fixed-left">

    <!-- Loader -->
    <div id="preloader">
        <div id="status">
            <div class="spinner"></div>
        </div>
    </div>

    <!-- Begin page -->
    <div id="wrapper">

        <!-- ========== Left Sidebar Start ========== -->
        <?= $this->include('layout/sidebar_left'); ?>
        <!-- Left Sidebar End -->

        <!-- Start right Content here -->

        <div class="content-page">
            <!-- Start content -->
            <div class="content">

                <!-- Top Bar Start -->
                <?= $this->include('layout/header'); ?>
                <!-- Top Bar End -->

                <div class="page-content-wrapper ">
                    <div class="container-fluid">
                        <!-- PANEL FILTER PERIODE & INDIKATOR KESEIMBANGAN (BALANCE) -->
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="card m-b-20">
                                    <div class="card-body">
                                        <div class="row align-items-end">
                                            <div class="col-md-4 form-group mb-md-0">
                                                <label for="periode_label" class="font-weight-bold">Judul Periode Laporan</label>
                                                <input type="text" class="form-control" id="periode_label" value="Laporan Tahunan <?= date('Y') ?>">
                                            </div>
                                            <div class="col-md-3 form-group mb-md-0">
                                                <label for="tanggal_cutoff" class="font-weight-bold">Posisi Per Tanggal (Cut-Off)</label>
                                                <input type="date" class="form-control" id="tanggal_cutoff" value="<?= esc($tanggal_default) ?>">
                                            </div>
                                            <div class="col-md-2 form-group mb-md-0">
                                                <button type="button" class="btn btn-primary btn-block" id="btn_tarik_data">
                                                    <i class="fa fa-refresh mr-1"></i> Tarik Data DB
                                                </button>
                                            </div>
                                            <div class="col-md-3 text-md-right mt-2 mt-md-0">
                                                <div class="small text-muted mb-1">Status Keseimbangan:</div>
                                                <span id="badge_balance" class="badge badge-warning p-2" style="font-size: 13px;">
                                                    MENGHITUNG...
                                                </span>
                                            </div>
                                        </div>

                                        <!-- Info Referensi dari Buku Kas & Penjualan -->
                                        <div class="alert alert-light border mt-3 mb-0 py-2 px-3 small d-flex flex-wrap justify-content-between">
                                            <span>
                                                <i class="fa fa-info-circle text-primary mr-1"></i>
                                                <strong>Referensi Saldo Akhir Buku Kas Sistem:</strong>
                                                <span id="info_saldo_kas" class="text-primary font-weight-bold">
                                                    Rp <?= number_format($auto['referensi_saldo_kas'], 0, ',', '.') ?>
                                                </span>
                                            </span>
                                            <span>
                                                <strong>Rincian Laba Berjalan:</strong>
                                                Laba Jual (<span id="info_laba_jual">Rp <?= number_format($auto['laba_penjualan'], 0, ',', '.') ?></span>)
                                                − Beban Listrik/WiFi/Ops (<span id="info_beban_ops">Rp <?= number_format($auto['beban_operasional'], 0, ',', '.') ?></span>)
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- FORM LAPORAN NERACA 2 SISI (ASET vs LIABILITAS & EKUITAS) -->
                        <form id="form_neraca">
                            <input type="hidden" name="id_neraca" id="id_neraca" value="">
                            <input type="hidden" name="status_laporan" id="status_laporan" value="Draft">

                            <div class="row">
                                <!-- KOLOM KIRI: ASET (AKTIVA) -->
                                <div class="col-lg-6">
                                    <div class="card m-b-30">
                                        <div class="card-header bg-primary text-white">
                                            <h5 class="card-title mb-0 text-white">ASET (AKTIVA)</h5>
                                        </div>
                                        <div class="card-body">
                                            <h6 class="text-uppercase text-muted font-weight-bold mb-3">1. Aset Lancar</h6>

                                            <!-- Sub-kelompok Rincian Kas -->
                                            <div class="bg-light p-3 rounded border mb-3">
                                                <div class="font-weight-bold text-dark mb-2">Kas dan Setara Kas (Rincian Terpisah):</div>

                                                <div class="form-group row mb-2">
                                                    <label class="col-sm-6 col-form-label">a. Kas Tunai (Brankas / Toko)</label>
                                                    <div class="col-sm-6">
                                                        <input type="number" step="any" class="form-control text-right input-aset" name="kas_tunai" id="kas_tunai" value="0">
                                                    </div>
                                                </div>

                                                <div class="form-group row mb-2">
                                                    <label class="col-sm-6 col-form-label">b. Kas Bank (Rekening PT)</label>
                                                    <div class="col-sm-6">
                                                        <input type="number" step="any" class="form-control text-right input-aset" name="kas_bank" id="kas_bank" value="0">
                                                    </div>
                                                </div>

                                                <div class="form-group row mb-2">
                                                    <label class="col-sm-6 col-form-label">c. Saldo Marketplace (Escrow)</label>
                                                    <div class="col-sm-6">
                                                        <input type="number" step="any" class="form-control text-right input-aset" name="kas_marketplace" id="kas_marketplace" value="0">
                                                    </div>
                                                </div>

                                                <div class="d-flex justify-content-between border-top pt-2 mt-2 font-weight-bold text-primary">
                                                    <span>Subtotal Kas & Setara Kas</span>
                                                    <span id="subtotal_kas">Rp 0</span>
                                                </div>
                                            </div>

                                            <div class="form-group row">
                                                <label class="col-sm-6 col-form-label">Piutang Usaha <span class="badge badge-soft-info">Auto DB</span></label>
                                                <div class="col-sm-6">
                                                    <input type="number" step="any" class="form-control text-right input-aset" name="piutang_usaha" id="piutang_usaha" value="<?= $auto['piutang_usaha'] ?>">
                                                </div>
                                            </div>

                                            <div class="form-group row">
                                                <label class="col-sm-6 col-form-label">Persediaan Barang Dagang (Gudang Utama) <span class="badge badge-soft-info">Auto DB</span></label>
                                                <div class="col-sm-6">
                                                    <input type="number" step="any" class="form-control text-right input-aset" name="persediaan_barang" id="persediaan_barang" value="<?= $auto['persediaan_barang'] ?>">
                                                </div>
                                            </div>

                                            <div class="form-group row">
                                                <label class="col-sm-6 col-form-label pl-4">Sub-akun: Persediaan RMA / Rusak <span class="badge badge-soft-info">Auto DB</span></label>
                                                <div class="col-sm-6">
                                                    <input type="number" step="any" class="form-control text-right input-aset" name="persediaan_rma" id="persediaan_rma" value="<?= $auto['persediaan_rma'] ?>">
                                                    <small class="text-muted">Berdasarkan stok dan harga beli master saat ini, bukan posisi historis cut-off.</small>
                                                </div>
                                            </div>

                                            <div class="form-group row">
                                                <label class="col-sm-6 col-form-label">Biaya Dibayar Dimuka</label>
                                                <div class="col-sm-6">
                                                    <input type="number" step="any" class="form-control text-right input-aset" name="biaya_dibayar_dimuka" id="biaya_dibayar_dimuka" value="0">
                                                </div>
                                            </div>

                                            <hr>
                                            <h6 class="text-uppercase text-muted font-weight-bold mb-2">2. Aset Tidak Lancar (Aset Tetap)</h6>
                                            <p class="small text-muted mb-3">
                                                * Terisi otomatis dari arus kas kategori "Aktiva Tetap (ASET)" s/d tanggal cut-off. Akumulasi penyusutan dihitung garis lurus dari Register Aset Inventaris hasil pembelian. Bangunan/kontrakan dan PC milik pribadi direktur (pinjam pakai) tidak dicatat.
                                            </p>

                                            <div class="form-group row">
                                                <label class="col-sm-6 col-form-label">Peralatan & Inventaris PT</label>
                                                <div class="col-sm-6">
                                                    <input type="number" step="any" class="form-control text-right input-aset" name="aset_tetap" id="aset_tetap" value="<?= $auto['aset_tetap'] ?? 0 ?>">
                                                </div>
                                            </div>

                                            <div class="form-group row">
                                                <label class="col-sm-6 col-form-label">Akumulasi Penyusutan (-)</label>
                                                <div class="col-sm-6">
                                                    <input type="number" step="any" class="form-control text-right" name="akumulasi_penyusutan" id="akumulasi_penyusutan" value="<?= $auto['akumulasi_penyusutan'] ?? 0 ?>">
                                                </div>
                                            </div>

                                            <div class="alert alert-primary d-flex justify-content-between align-items-center font-weight-bold mb-0 mt-4" style="font-size: 15px;">
                                                <span>TOTAL ASET</span>
                                                <span id="label_total_aset">Rp 0</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- KOLOM KANAN: LIABILITAS & EKUITAS (PASIVA) -->
                                <div class="col-lg-6">
                                    <div class="card m-b-30">
                                        <div class="card-header bg-dark text-white">
                                            <h5 class="card-title mb-0 text-white">LIABILITAS & EKUITAS (PASIVA)</h5>
                                        </div>
                                        <div class="card-body">
                                            <h6 class="text-uppercase text-muted font-weight-bold mb-3">1. Liabilitas (Kewajiban)</h6>

                                            <div class="form-group row">
                                                <label class="col-sm-6 col-form-label">Utang Usaha (Supplier) <span class="badge badge-soft-info">Auto DB</span></label>
                                                <div class="col-sm-6">
                                                    <input type="number" step="any" class="form-control text-right input-pasiva" name="utang_usaha" id="utang_usaha" value="<?= $auto['utang_usaha'] ?>">
                                                </div>
                                            </div>

                                            <div class="form-group row">
                                                <label class="col-sm-6 col-form-label">Utang Pajak (PPh Final 0,5%)</label>
                                                <div class="col-sm-6">
                                                    <input type="number" step="any" class="form-control text-right input-pasiva" name="utang_pajak" id="utang_pajak" value="0">
                                                </div>
                                            </div>

                                            <div class="form-group row">
                                                <label class="col-sm-6 col-form-label">Utang Biaya Operasional (Listrik/WiFi)</label>
                                                <div class="col-sm-6">
                                                    <input type="number" step="any" class="form-control text-right input-pasiva" name="utang_biaya_operasional" id="utang_biaya_operasional" value="0">
                                                </div>
                                            </div>

                                            <div class="form-group row">
                                                <label class="col-sm-6 col-form-label">Utang Pemegang Saham <span class="badge badge-soft-info">Auto DB</span></label>
                                                <div class="col-sm-6">
                                                    <input type="number" step="any" class="form-control text-right input-pasiva" name="utang_pemegang_saham" id="utang_pemegang_saham" value="<?= $auto['utang_pemegang_saham'] ?? 0 ?>">
                                                </div>
                                            </div>

                                            <hr>
                                            <h6 class="text-uppercase text-muted font-weight-bold mb-3">2. Ekuitas (Modal PT Perorangan)</h6>

                                            <div class="form-group row">
                                                <label class="col-sm-6 col-form-label">Modal Disetor (Sertifikat AHU)</label>
                                                <div class="col-sm-6">
                                                    <input type="number" step="any" class="form-control text-right input-pasiva" name="modal_disetor" id="modal_disetor" value="<?= $auto['modal_disetor'] ?>">
                                                </div>
                                            </div>

                                            <div class="form-group row">
                                                <label class="col-sm-6 col-form-label">Saldo Laba Ditahan <span class="badge badge-soft-info">Auto DB</span></label>
                                                <div class="col-sm-6">
                                                    <input type="number" step="any" class="form-control text-right input-pasiva" name="laba_ditahan" id="laba_ditahan" value="<?= $auto['laba_ditahan'] ?>">
                                                </div>
                                            </div>

                                            <div class="form-group row">
                                                <label class="col-sm-6 col-form-label">Laba / (Rugi) Tahun Berjalan <span class="badge badge-soft-info">Auto DB</span></label>
                                                <div class="col-sm-6">
                                                    <input type="number" step="any" class="form-control text-right input-pasiva" name="laba_tahun_berjalan" id="laba_tahun_berjalan" value="<?= $auto['laba_tahun_berjalan'] ?>">
                                                </div>
                                            </div>

                                            <div class="form-group row">
                                                <label class="col-sm-6 col-form-label">Dividen Interim (-) <span class="badge badge-soft-info">Auto DB</span></label>
                                                <div class="col-sm-6">
                                                    <input type="number" step="any" min="0" class="form-control text-right input-pasiva" name="dividen_interim" id="dividen_interim" value="<?= $auto['dividen_interim'] ?? 0 ?>">
                                                </div>
                                            </div>

                                            <div class="form-group mt-3">
                                                <label for="catatan" class="small font-weight-bold">Catatan Penjelasan Laporan (CALK Singkat):</label>
                                                <textarea class="form-control" name="catatan" id="catatan" rows="2">Bangunan tempat usaha dan perangkat komputer operasional merupakan aset pribadi yang dipinjampakaikan tanpa sewa kepada perseroan. Beban operasional rutin yang ditanggung perseroan meliputi biaya listrik dan internet (WiFi).</textarea>
                                            </div>

                                            <div class="alert alert-dark d-flex justify-content-between align-items-center font-weight-bold mb-0 mt-3" style="font-size: 15px;">
                                                <span>TOTAL LIABILITAS & EKUITAS</span>
                                                <span id="label_total_pasiva">Rp 0</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- TOMBOL AKSI SIMPAN DRAFT / KUNCI LAPORAN -->
                            <div class="row mb-4">
                                <div class="col-lg-12 text-right">
                                    <button type="button" class="btn btn-primary waves-effect waves-light mr-2" id="btn_simpan_draft">
                                        <i class="fa fa-save mr-1"></i> Simpan Draft Neraca
                                    </button>
                                    <button type="button" class="btn btn-success waves-effect waves-light" id="btn_kunci_neraca">
                                        <i class="fa fa-lock mr-1"></i> Kunci Laporan (Final AHU)
                                    </button>
                                </div>
                            </div>
                        </form>

                        <!-- TABEL RIWAYAT LAPORAN NERACA TERSIMPAN (DATATABLES HERMAWAN) -->
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <h4 class="mt-0 header-title mb-4">Arsip Laporan Neraca Tersimpan</h4>

                                        <div class="table-responsive">
                                            <table id="tbl-neraca" class="table table-bordered table-striped dt-responsive nowrap" style="width: 100%;">
                                                <thead class="thead-light">
                                                    <tr>
                                                        <th>Periode Laporan</th>
                                                        <th width="14%">Tgl Cut-Off</th>
                                                        <th width="18%" class="text-right">Total Aset</th>
                                                        <th width="18%" class="text-right">Liabilitas & Ekuitas</th>
                                                        <th width="12%" class="text-center">Status</th>
                                                        <th width="14%" class="text-center">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div><!-- container -->

                </div> <!-- Page content Wrapper -->

            </div> <!-- content -->

            <footer class="footer">
                <?= $this->include('layout/footerc'); ?>
            </footer>

        </div>
        <!-- End Right content here -->
    </div>
    <!-- END wrapper -->
    <?= $this->include('layout/footer_js'); ?>
    <?php $neracaJsPath = FCPATH . 'assets/js/neraca.js'; ?>
    <script src="/assets/js/neraca.js?v=<?= is_file($neracaJsPath) ? (int) filemtime($neracaJsPath) : 1; ?>"></script>
</body>

</html>