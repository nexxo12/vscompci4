<!DOCTYPE html>
<?php
/**
 * @var string $tittle
 * @var string $autonumPJ
 */
?>
<html>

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
                                            <li class="breadcrumb-item"><a href="#">Transaksi</a></li>
                                            <li class="breadcrumb-item active">Proforma Invoice</li>
                                        </ol>
                                    </div>
                                    <h4 class="page-title">Proforma Invoice</h4>
                                </div>
                            </div>
                        </div>
                        <!-- end page title end breadcrumb -->

                        <div class="row">
                            <div class="col-lg-12">
                                <div class="card m-b-30">
                                    <form action="" method="POST" id="form_proforma">
                                        <div class="card-body">
                                            <div class="row">
                                                <!-- Kolom Kiri: Info Customer -->
                                                <div class="col-lg-6">
                                                    <div class="card m-b-30">
                                                        <div class="card-body">
                                                            <h4 class="mt-0 header-title mb-4">Info Customer</h4>

                                                            <div class="form-group row">
                                                                <label for="tanggal" class="col-sm-3 col-form-label">Tanggal</label>
                                                                <div class="col-sm-9">
                                                                    <input class="form-control" type="date" name="tanggal" id="tanggal" value="<?= date('Y-m-d') ?>" required>
                                                                </div>
                                                            </div>

                                                            <div class="form-group row">
                                                                <label for="nama" class="col-sm-3 col-form-label">Nama</label>
                                                                <div class="col-sm-9">
                                                                    <input class="form-control" type="text" name="nama" id="nama" placeholder="Nama customer / instansi" required>
                                                                </div>
                                                            </div>

                                                            <div class="form-group row">
                                                                <label for="alamat" class="col-sm-3 col-form-label">Alamat</label>
                                                                <div class="col-sm-9">
                                                                    <textarea class="form-control" name="alamat" id="alamat" rows="2" placeholder="Alamat lengkap customer"></textarea>
                                                                </div>
                                                            </div>

                                                            <div class="form-group row">
                                                                <label for="note" class="col-sm-3 col-form-label">Note</label>
                                                                <div class="col-sm-9">
                                                                    <input class="form-control" type="text" name="note" id="note" placeholder="Optional...">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>

                                                <!-- Kolom Kanan: Detail Barang & Pembayaran -->
                                                <div class="col-lg-6">
                                                    <div class="card m-b-30">
                                                        <div class="card-body">
                                                            <h4 class="mt-0 header-title mb-4">Detail Barang</h4>

                                                            <div class="form-group row">
                                                                <label for="invoice" class="col-sm-3 col-form-label">Invoice</label>
                                                                <div class="col-sm-9">
                                                                    <input class="form-control" type="text" name="invoice" id="invoice" value="PFR-VSC<?= date('dm'); ?><?= date('y'); ?>-<?= $autonumPJ; ?>" placeholder="Nomor Proforma Invoice" required readonly>
                                                                </div>
                                                            </div>

                                                            <div class="form-group row">
                                                                <label for="idbarang" class="col-sm-3 col-form-label">Nama Barang</label>
                                                                <div class="col-sm-9">
                                                                    <select class="form-control select2" name="nama_barang" id="nama_barang" style="width: 100%;" required>
                                                                        <option value="">-- Pilih Barang --</option>
                                                                        <!-- Isi loop <option> data barang Anda tetap di sini -->
                                                                    </select>
                                                                </div>
                                                            </div>

                                                            <div class="form-group row">
                                                                <label for="qty" class="col-sm-3 col-form-label">Qty</label>
                                                                <div class="col-sm-4">
                                                                    <input class="form-control" type="number" name="qty" id="qty" min="1" value="1" required>
                                                                </div>
                                                            </div>

                                                            <div class="form-group row">
                                                                <label for="harga" class="col-sm-3 col-form-label">Harga</label>
                                                                <div class="col-sm-9">
                                                                    <input class="form-control" type="number" name="harga" id="harga" min="0" value="0" required>
                                                                </div>
                                                            </div>

                                                            <div class="form-group row">
                                                                <label for="dp" class="col-sm-3 col-form-label">DP</label>
                                                                <div class="col-sm-9">
                                                                    <input class="form-control" type="number" name="dp" id="dp" min="0" value="0">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Tombol Submit -->
                                            <div class="text-center">
                                                <button type="submit" class="btn btn-primary waves-effect waves-light" id="btn_simpan_proforma">
                                                    Add Item
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Card Daftar Keranjang Proforma (Tanpa Database) -->
                        <div class="row" id="area_cart_proforma">
                            <div class="col-lg-12">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <h4 class="mt-0 header-title mb-0">Daftar Item Proforma</h4>
                                            <button type="button" class="btn btn-outline-danger btn-sm" id="btn_reset_cart">
                                                <i class="fa fa-trash mr-1"></i> Kosongkan Daftar
                                            </button>
                                        </div>

                                        <div class="table-responsive">
                                            <table class="table table-bordered table-hover mb-0">
                                                <thead class="thead-light">
                                                    <tr>
                                                        <th width="5%" class="text-center">No</th>
                                                        <th>Nama Barang / Spesifikasi</th>
                                                        <th width="10%" class="text-center">Qty</th>
                                                        <th width="18%" class="text-right">Harga Satuan</th>
                                                        <th width="18%" class="text-right">Subtotal</th>
                                                        <th width="8%" class="text-center">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="tbody_cart_proforma">
                                                    <!-- Diisi otomatis oleh JavaScript -->
                                                </tbody>
                                                <tfoot>
                                                    <tr>
                                                        <th colspan="4" class="text-right">Total Tagihan</th>
                                                        <th class="text-right" id="label_grand_total">Rp 0</th>
                                                        <th></th>
                                                    </tr>
                                                    <tr>
                                                        <th colspan="4" class="text-right">DP (Uang Muka)</th>
                                                        <th class="text-right text-primary" id="label_dp">Rp 0</th>
                                                        <th></th>
                                                    </tr>
                                                    <tr class="table-active">
                                                        <th colspan="4" class="text-right">Sisa Pembayaran</th>
                                                        <th class="text-right text-danger" id="label_sisa_bayar">Rp 0</th>
                                                        <th></th>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>

                                        <!-- Form tersembunyi untuk mengirim data ke halaman Print CI4 tanpa simpan DB -->
                                        <form action="<?= base_url('transaksi/cetak_proforma') ?>" method="POST" target="_blank" id="form_cetak_proforma" class="mt-3 d-flex justify-content-end" style="gap: 8px;">
                                            <input type="hidden" name="data_proforma_json" id="data_proforma_json">
                                            <button type="button" class="btn btn-outline-secondary waves-effect" id="btn_selesai_proforma">
                                                <i class="fa fa-check-circle mr-1"></i> Selesai / Reset Baru
                                            </button>
                                            <button type="submit" class="btn btn-success waves-effect waves-light">
                                                <i class="fa fa-print mr-1"></i> Cetak Proforma Invoice
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div><!-- container -->

                </div> <!-- Page content Wrapper -->

            </div> <!-- content -->

            <?= $this->include('layout/footerc'); ?>

        </div>
        <!-- End Right content here -->

    </div>
    <!-- END wrapper -->
    <?= $this->include('layout/footer_js'); ?>
</body>

<script src="/assets/js/proforma.js"></script>

</html>