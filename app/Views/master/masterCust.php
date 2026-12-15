<!DOCTYPE html>
<html>
<?php

/** @var string $tittle
 * @var string $id_pelanggan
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
                        <div class="row">
                            <!-- KOLOM KIRI: FORM INPUT DATA CUSTOMER -->
                            <div class="col-lg-4">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <h4 class="mt-0 header-title mb-4">Input Data Customer</h4>

                                        <form id="form_tambah_customer" method="POST">
                                            <div class="form-group">
                                                <label for="id_pelanggan">ID Pelanggan <span class="text-muted small">(Auto Generate)</span></label>
                                                <input type="text" class="form-control bg-light font-weight-bold" name="id_pelanggan" id="id_pelanggan" value="<?= esc($id_pelanggan) ?>" readonly>
                                            </div>

                                            <div class="form-group">
                                                <label for="nama">Nama Customer <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="nama" id="nama" maxlength="256" placeholder="Masukkan nama customer" required>
                                            </div>

                                            <div class="form-group">
                                                <label for="alamat_cust">Alamat</label>
                                                <textarea class="form-control" name="alamat_cust" id="alamat_cust" rows="3" maxlength="100" placeholder="Masukkan alamat customer"></textarea>
                                            </div>

                                            <div class="form-group">
                                                <label for="hp">No. HP / Telepon</label>
                                                <input type="text" class="form-control" name="hp" id="hp" maxlength="20" placeholder="Contoh: 08123456789">
                                            </div>

                                            <div class="text-right mt-4">
                                                <button type="reset" class="btn btn-secondary waves-effect mr-1">Reset</button>
                                                <button type="submit" class="btn btn-primary waves-effect waves-light" id="btn_simpan_customer">
                                                    <i class="fa fa-save mr-1"></i> Simpan
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- KOLOM KANAN: DAFTAR DATA CUSTOMER (DATATABLE) -->
                            <div class="col-lg-8">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <h4 class="mt-0 header-title mb-4">Daftar Data Customer</h4>

                                        <div class="table-responsive">
                                            <table id="tbl-customer" class="table table-bordered table-striped nowrap" style="min-width: 650px; width: 100%;">
                                                <thead class="thead-light">
                                                    <tr>
                                                        <th width="14%">ID Cust</th>
                                                        <th width="26%">Nama Customer</th>
                                                        <th>Alamat</th>
                                                        <th width="16%">No. HP</th>
                                                        <th width="13%" class="text-center">Aksi</th>
                                                    </tr>
                                                </thead>
                                                <tbody></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- MODAL EDIT CUSTOMER -->
                        <div class="modal fade" id="ModalEditCustomer" tabindex="-1" role="dialog" aria-labelledby="ModalEditCustomerLabel" aria-hidden="true">
                            <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="ModalEditCustomerLabel">Edit Data Customer</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">×</span>
                                        </button>
                                    </div>
                                    <form id="form_edit_customer" method="POST">
                                        <div class="modal-body">
                                            <div class="form-group">
                                                <label for="edit_id_pelanggan">ID Pelanggan</label>
                                                <input type="text" class="form-control bg-light font-weight-bold" name="edit_id_pelanggan" id="edit_id_pelanggan" readonly>
                                            </div>

                                            <div class="form-group">
                                                <label for="edit_nama">Nama Customer <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="edit_nama" id="edit_nama" maxlength="256" required>
                                            </div>

                                            <div class="form-group">
                                                <label for="edit_alamat_cust">Alamat</label>
                                                <textarea class="form-control" name="edit_alamat_cust" id="edit_alamat_cust" rows="3" maxlength="100"></textarea>
                                            </div>

                                            <div class="form-group">
                                                <label for="edit_hp">No. HP / Telepon</label>
                                                <input type="text" class="form-control" name="edit_hp" id="edit_hp" maxlength="20">
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary waves-effect" data-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-primary waves-effect waves-light" id="btn_update_customer">
                                                <i class="fa fa-save mr-1"></i> Update
                                            </button>
                                        </div>
                                    </form>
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
    <script src="/assets/js/customer.js"></script>
</body>

</html>