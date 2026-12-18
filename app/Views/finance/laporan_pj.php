<!DOCTYPE html>
<html>
<?php
/**
 * @var string $tittle
 */
$laporanIsKasir = strtolower(trim((string) session()->get('LEVEL'))) === 'kasir';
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

                        <div class="row">
                            <div class="col-sm-12">
                                <div class="page-title-box">
                                    <div class="btn-group float-right">
                                        <ol class="breadcrumb hide-phone p-0 m-0">
                                            <li class="breadcrumb-item"><a href="/">VSKomputer</a></li>
                                            <li class="breadcrumb-item active">Laporan Penjualan</li>
                                        </ol>
                                    </div>
                                    <h4 class="page-title">Laporan Penjualan</h4>
                                </div>
                            </div>
                        </div>
                        <!-- end page title end breadcrumb -->
                        <div class="row mb-3">
                            <!-- Tambahkan d-flex dan align-items-center agar teks dan input sejajar secara horizontal -->
                            <div class="col-md-4 d-flex align-items-center">
                                <!-- Tambahkan label teks di sini -->
                                <label for="pj_start_date" style="white-space: nowrap; margin-right: 10px;">Start Date</label>
                                <input type="date" id="pj_start_date" class="form-control" placeholder="Tanggal Awal">
                            </div>

                            <div class="col-md-4 d-flex align-items-center">
                                <!-- Tambahkan label teks di sini -->
                                <label for="pj_end_date" style="white-space: nowrap; margin-right: 10px;">End Date</label>
                                <input type="date" id="pj_end_date" class="form-control" placeholder="Tanggal Akhir" value="<?= date('Y-m-d'); ?>">
                            </div>

                            <div class="col-md-4">
                                <button id="btn-filter-pj" class="btn btn-primary mdi mdi-filter"></button>
                                <button id="btn-reset-pj" class="btn btn-secondary mdi mdi-refresh"></button>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-lg-12">
                                <div class="card m-b-30">
                                    <div class="card-body">

                                        <div class="table-responsive">
                                            <table class="table table-bordered table-striped" id="tbl-laporanpj" data-role="<?= esc($laporanIsKasir ? 'kasir' : 'super'); ?>">
                                                <thead>
                                                    <tr>
                                                        <th>Nota</th>
                                                        <th>Tanggal Beli</th>
                                                        <th>Jatuh Tempo</th>
                                                        <th>Customer</th>
                                                        <th>Keterangan</th>
                                                        <th>Total Penjualan</th>
                                                        <?php if (!$laporanIsKasir) : ?>
                                                        <th>Modal</th>
                                                        <th>Biaya kurang</th>
                                                        <th>Biaya lebih</th>
                                                        <th>Admin MP</th>
                                                        <th>Laba Bersih</th>
                                                        <th>Status Pencairan</th>
                                                        <?php endif; ?>
                                                        <th style="width: 12%; text-align:center">Aksi</th>
                                                        <!-- <th></th>
                                                        <th></th> -->
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div> <!-- end col -->

                        </div> <!-- end row -->

                    </div><!-- container -->

                </div> <!-- Page content Wrapper -->

            </div> <!-- content -->

            <footer class="footer">
                <?= $this->include('layout/footerc'); ?>
            </footer>

        </div>
        <!-- End Right content here -->
        <?php if (!$laporanIsKasir) : ?>
        <!-- Modal edit-->
        <div class="modal fade" id="modal-edit" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLabel">Edit</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form action="" id="form-info-invoice">
                            <div class="row border rounded-3 p-4 bg-white shadow-sm">
                                <div class="col">
                                    <div class="form-group">
                                        <label for="exampleInputEmail1">Nota</label>
                                        <input type="text" class="form-control" name="invoice-laporan-edit" id="invoice-laporan-edit" value="" readonly>
                                        <label for="exampleInputEmail1">Tanggal</label>
                                        <input type="date" class="form-control" name="tangal-laporan-edit" id="tangal-laporan-edit" value="">
                                        <label for="exampleInputEmail1">Jatuh Tempo</label>
                                        <input type="date" class="form-control" name="jatuh-tempo-laporan-edit" id="jatuh-tempo-laporan-edit" value="">
                                        <label for="exampleInputEmail1">Customer</label>
                                        <input type="text" class="form-control" name="customer-laporan-edit" id="customer-laporan-edit" value="">
                                        <label for="exampleInputEmail1">Keterangan</label>
                                        <input type="text" class="form-control" name="keterangan-laporan-edit" id="keterangan-laporan-edit" value="">
                                        <label for="exampleInputEmail1">Modal</label>
                                        <input type="number" class="form-control" name="modal-laporan-edit" oninput="this.value = this.value.replace(/[.,]/g, '')" id="modal-laporan-edit" value="0" readonly>


                                    </div>
                                </div>
                                <div class="col">
                                    <div class="form-group">
                                        <label for="exampleInputEmail1">Biaya Kurang (-)</label>
                                        <input type="number" class="form-control" name="biayamin-laporan-edit" id="biayamin-laporan-edit" value="0">
                                        <label for="exampleInputEmail1">Biaya Lebih (+)</label>
                                        <input type="number" class="form-control" name="biayaplus-laporan-edit" id="biayaplus-laporan-edit" value="0">
                                        <label for="exampleInputEmail1">Biaya Admin</label>
                                        <input type="number" class="form-control" name="biayaadm-laporan-edit" oninput="this.value = this.value.replace(/[.,]/g, '')" id="biayaadm-laporan-edit" value="0">
                                        <label for="exampleInputEmail1">Total Penjualan</label>
                                        <input type="number" class="form-control" name="gtotal-laporan-edit" id="gtotal-laporan-edit" value="" readonly>
                                        <label for="exampleInputEmail1">Status</label>
                                        <input type="number" class="form-control" name="status-laporan-edit" id="status-laporan-edit" value="" readonly>
                                        <!-- <label for="exampleInputEmail1">Laba</label> -->
                                        <input type="number" class="form-control" name="laba-laporan-edit" id="laba-laporan-edit" value="" readonly hidden>

                                        <br>
                                    </div>
                                </div>
                            </div>
                        </form>
                        <br>
                        <div clas="" style="display: flex; justify-content: center;">
                            <button type="button" class="btn btn-primary waves-effect waves-light" id="alertify-success" onclick="save_edit_invoice()">
                                <span id="text-simpan">Save</span>
                                <span id="loading-simpan" class="spinner-border spinner-border-sm" role="status" aria-hidden="true" style="display:none;"></span>
                            </button>
                        </div>
                        <br>
                        <div class="form-row align-items-end mb-3">
                            <!-- Kolom 1: Input Pencarian + Tombol -->
                            <div class="col-12 col-md-auto mb-2 mb-md-0">
                                <label class="d-block small font-weight-bold text-muted mb-0">Cari Barang</label>
                                <button class="btn btn-primary btn-block" type="button" id="btn_cari_barang_laporan_pj" title="Cari Barang" onclick="cari_barang_laporan_pj()">
                                    <i class="fa fa-search"></i>
                                </button>
                            </div>

                            <!-- Kolom 2: ID Penjualan -->
                            <div class="col-6 col-md-2 mb-2 mb-md-0" style="display: none;">
                                <label for="id_penjualan_edit_laporan_pj" class="d-block small font-weight-bold text-muted mb-0">ID Penjualan</label>
                                <input type="text" class="form-control" id="id_penjualan_edit_laporan_pj" name="id_penjualan_edit_laporan_pj" value="" readonly>
                            </div>

                            <!-- Kolom 3: ID Barang -->
                            <div class="col-6 col-md-2 mb-2 mb-md-0">
                                <label for="id_barang_edit_laporan_pj" class="d-block small font-weight-bold text-muted mb-0">ID Barang</label>
                                <input type="text" class="form-control" id="id_barang_edit_laporan_pj" name="id_barang_edit_laporan_pj" value="" readonly>
                            </div>

                            <!-- Kolom 4: ID Pelanggan -->
                            <div class="col-6 col-md-2" style="display: none;">
                                <label for="id_pelanggan_edit_laporan_pj" class="d-block small font-weight-bold text-muted mb-0">ID Pelanggan</label>
                                <input type="text" class="form-control" id="id_pelanggan_edit_laporan_pj" name="id_pelanggan_edit_laporan_pj" value="" readonly>
                            </div>

                            <div class="col-6 col-md-2" style="display: none;">
                                <label for="id_login_edit_laporan_pj" class="d-block small font-weight-bold text-muted mb-0">ID login</label>
                                <input type="text" class="form-control" id="id_login_edit_laporan_pj" name="id_login_edit_laporan_pj" value="" readonly>
                            </div>

                            <div class="col-6 col-md-2" style="display: none;">
                                <label for="customer_edit_laporan_pj" class="d-block small font-weight-bold text-muted mb-0">customer</label>
                                <input type="text" class="form-control" id="customer_edit_laporan_pj" name="customer_edit_laporan_pj" value="" readonly>
                            </div>

                            <div class="col-6 col-md-2" style="display: none;">
                                <label for="ref_edit_laporan_pj" class="d-block small font-weight-bold text-muted mb-0">ref</label>
                                <input type="text" class="form-control" id="ref_edit_laporan_pj" name="ref_edit_laporan_pj" value="" readonly>
                            </div>

                            <div class="col-6 col-md-2" style="display: none;">
                                <label for="alamat_edit_laporan_pj" class="d-block small font-weight-bold text-muted mb-0">Alamat</label>
                                <input type="text" class="form-control" id="alamat_edit_laporan_pj" name="alamat_edit_laporan_pj" value="">
                            </div>

                            <div class="col-6 col-md-2">
                                <label for="hargamodal_edit_laporan_pj" class="d-block small font-weight-bold text-muted mb-0">modal</label>
                                <input type="number" class="form-control" id="hargamodal_edit_laporan_pj" name="hargamodal_edit_laporan_pj" value="" readonly>
                            </div>

                            <div class="col-6 col-md-2">
                                <label for="qty_edit_laporan_pj" class="d-block small font-weight-bold text-muted mb-0">QTY</label>
                                <input type="number" class="form-control text-right" id="qty_edit_laporan_pj" name="qty_edit_laporan_pj" value="0">
                            </div>

                            <!-- Kolom 5: Harga Jual -->
                            <div class="col-6 col-md-2">
                                <label for="hargajual_edit_laporan_pj" class="d-block small font-weight-bold text-muted mb-0">Harga Jual</label>
                                <input type="number" class="form-control text-right" id="hargajual_edit_laporan_pj" name="hargajual_edit_laporan_pj" value="0">
                            </div>

                            <div class="col-6 col-md-auto">
                                <label class="d-block small mb-0"> </label>
                                <button type="button" class="btn btn-success btn-block px-4" id="btn_update_barang_laporan_pj" onclick="update_barang_laporan_pj()">
                                    <i class="fa fa-save mr-1"></i> Update
                                </button>
                            </div>

                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>Kode Barang</th>
                                        <th>Nama Barang</th>
                                        <th>QTY</th>
                                        <th>Harga Jual</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="view-edit-invoice-laporan">
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
        <!-- END Modal edit-->
        <!-- Modal Cari barang laporan PJ-->
        <div class="modal fade" id="modal-cari-barang-laporan-pj" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLabel">Cari Barang</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped w-100" id="tbl-cari-barang-laporan-pj" width="100%" style="width: 100%;">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Nama Barang</th>
                                        <th>Stok</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="">
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>

                    </div>
                </div>
            </div>
        </div>
        <!-- end model Cari barang laporan PJ -->



        <!-- Modal VIEW invoice-->
        <div class="modal fade" id="modal-view" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLabel">View Nota</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        Invoice: <span id="no-invoice" style="font-size: medium;"></span><br>
                        Ref: <span id="ref-invoice" style="font-size: medium;"></span> <br>
                        Nama: <span id="nama-invoice" style="font-size: medium;"></span> <br>
                        Alamat: <span id="alamat-invoice" style="font-size: medium;"></span> <br>
                        Tanggal: <span id="tgl-invoice" style="font-size: medium;"></span><br>
                        Kasir: <span id="kasir" style="font-size: medium;"></span>
                        <br>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped" id="">
                                <thead>
                                    <tr>
                                        <th>No.</th>
                                        <th>Kode</th>
                                        <th>Barang</th>
                                        <th>QTY</th>
                                        <th>Modal</th>
                                        <th>Harga Jual</th>
                                        <th>Laba</th>
                                    </tr>
                                </thead>
                                <tbody id="data-view-invoice">
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <th colspan="3" style="text-align: right;">Total</th>
                                        <th><span id="total-qty"></span></th>
                                        <th><span id="total-modal"></span></th>
                                        <th><span id="total-harga"></span></th>
                                        <th><span id="total-laba"></span></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>

                    </div>
                </div>
            </div>
        </div>
        <!-- END Modal VIEW-->
        <?php endif; ?>
    </div>
    <!-- END wrapper -->
    <?= $this->include('layout/footer_js'); ?>
</body>

</html>