<!DOCTYPE html>
<html>
<?php

/** @var string $tittle
 * @var mixed $id_supp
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
                            <div class="col-sm-12">
                                <div class="page-title-box">
                                    <div class="btn-group float-right">
                                        <ol class="breadcrumb hide-phone p-0 m-0">
                                            <li class="breadcrumb-item"><a href="/">VSKomputer</a></li>
                                            <li class="breadcrumb-item active">Master Supplier</li>
                                        </ol>
                                    </div>
                                    <h4 class="page-title">Master Supplier</h4>
                                </div>
                            </div>
                        </div>
                        <!-- end page title end breadcrumb -->

                        <div class="row">
                            <!-- KOLOM KIRI: FORM INPUT DATA SUPPLIER -->
                            <div class="col-lg-4">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <h4 class="mt-0 header-title mb-4">Input Data Supplier</h4>

                                        <form id="form_tambah_supplier" method="POST">
                                            <div class="form-group">
                                                <label for="id_supp">ID Supplier <span class="text-muted small">(Auto Generate)</span></label>
                                                <input type="text" class="form-control bg-light font-weight-bold" name="id_supp" id="id_supp" value="<?= esc($id_supp) ?>" readonly>
                                            </div>

                                            <div class="form-group">
                                                <label for="nama">Nama Supplier <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="nama" id="nama" maxlength="100" placeholder="Masukkan nama supplier" required>
                                            </div>

                                            <div class="form-group">
                                                <label for="alamat">Alamat</label>
                                                <textarea class="form-control" name="alamat" id="alamat" rows="3" maxlength="200" placeholder="Masukkan alamat lengkap supplier"></textarea>
                                            </div>

                                            <div class="form-group">
                                                <label for="no_hp">No. HP / Telepon</label>
                                                <input type="text" class="form-control" name="no_hp" id="no_hp" maxlength="15" placeholder="Contoh: 08123456789">
                                            </div>
                                            <div class="form-group">
                                                <label for="jenis_supplier">Jenis Supplier</label>
                                                <select class="form-control" name="jenis_supplier" id="jenis_supplier">
                                                    <option value="DAGANG">DAGANG - Supplier Barang Dagang</option>
                                                    <option value="ASET_INVENTARIS">ASET_INVENTARIS - Supplier Aset / Inventaris</option>
                                                </select>
                                            </div>

                                            <div class="text-right mt-4">
                                                <button type="reset" class="btn btn-secondary waves-effect mr-1">Reset</button>
                                                <button type="submit" class="btn btn-primary waves-effect waves-light" id="btn_simpan_supplier">
                                                    <i class="fa fa-save mr-1"></i> Simpan
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>

                            <!-- KOLOM KANAN: DAFTAR DATA SUPPLIER (DATATABLE) -->
                            <div class="col-lg-8">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <h4 class="mt-0 header-title mb-4">Daftar Data Supplier</h4>

                                        <div class="table-responsive">
                                            <table id="tbl-supplier" class="table table-bordered table-striped nowrap" style="min-width: 650px; width: 100%;">
                                                <thead class="thead-light">
                                                    <tr>
                                                        <th width="14%">ID Supp</th>
                                                        <th width="25%">Nama Supplier</th>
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

                        <!-- MODAL EDIT SUPPLIER -->
                        <div class="modal fade" id="ModalEditSupplier" tabindex="-1" role="dialog" aria-labelledby="ModalEditSupplierLabel" aria-hidden="true">
                            <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="ModalEditSupplierLabel">Edit Data Supplier</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">×</span>
                                        </button>
                                    </div>
                                    <form id="form_edit_supplier" method="POST">
                                        <div class="modal-body">
                                            <div class="form-group">
                                                <label for="edit_id_supp">ID Supplier</label>
                                                <input type="text" class="form-control bg-light font-weight-bold" name="edit_id_supp" id="edit_id_supp" readonly>
                                            </div>

                                            <div class="form-group">
                                                <label for="edit_nama">Nama Supplier <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="edit_nama" id="edit_nama" maxlength="100" required>
                                            </div>

                                            <div class="form-group">
                                                <label for="edit_alamat">Alamat</label>
                                                <textarea class="form-control" name="edit_alamat" id="edit_alamat" rows="3" maxlength="200"></textarea>
                                            </div>

                                            <div class="form-group">
                                                <label for="edit_no_hp">No. HP / Telepon</label>
                                                <input type="text" class="form-control" name="edit_no_hp" id="edit_no_hp" maxlength="15">
                                            </div>
                                            <div class="form-group">
                                                <label for="edit_jenis_supplier">Jenis Supplier</label>
                                                <select class="form-control" name="edit_jenis_supplier" id="edit_jenis_supplier">
                                                    <option value="DAGANG">DAGANG - Supplier Barang Dagang</option>
                                                    <option value="ASET_INVENTARIS">ASET_INVENTARIS - Supplier Aset / Inventaris</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary waves-effect" data-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-primary waves-effect waves-light" id="btn_update_supplier">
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
</body>
<script src="/assets/js/supplier.js"></script>

</html>