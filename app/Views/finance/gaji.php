<?php

/**
 * @var mixed $tittle
 * @var mixed $tahun
 * @var mixed $bulan
 */
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($tittle); ?></title>
    <?= $this->include('layout/header_head'); ?>
    <style>
        body {
            background: #f8f9fc;
        }

        .payroll-card {
            border: 0;
            border-radius: 10px;
            box-shadow: 0 4px 18px rgba(50, 50, 93, .08);
        }

        .payroll-summary {
            border-left: 4px solid #5e72e4;
        }

        .payroll-summary.paid {
            border-left-color: #2dce89;
        }

        .payroll-summary.unpaid {
            border-left-color: #fb6340;
        }

        .payroll-summary.people {
            border-left-color: #11cdef;
        }

        .summary-label {
            color: #8898aa;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        .summary-value {
            color: #32325d;
            font-size: 20px;
            font-weight: 700;
            margin: 7px 0 0;
        }

        .payroll-actions {
            white-space: nowrap;
        }

        .payroll-actions .btn {
            margin-right: 3px;
        }

        #payroll-table th {
            white-space: nowrap;
        }

        .payroll-total {
            color: #32325d;
            font-weight: 700;
        }
    </style>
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
                                            <li class="breadcrumb-item"><a href="/karyawan">Karyawan</a></li>
                                            <li class="breadcrumb-item active">Gaji</li>
                                        </ol>
                                    </div>
                                    <h4 class="page-title">Data Gaji Karyawan</h4>
                                </div>
                            </div>
                        </div>

                        <div class="row align-items-end mb-3">
                            <div class="col-md-2 form-group mb-2">
                                <label for="filter-bulan">Bulan</label>
                                <select id="filter-bulan" class="form-control">
                                    <?php
                                    $namaBulan = [
                                        1 => 'Januari',
                                        'Februari',
                                        'Maret',
                                        'April',
                                        'Mei',
                                        'Juni',
                                        'Juli',
                                        'Agustus',
                                        'September',
                                        'Oktober',
                                        'November',
                                        'Desember',
                                    ];
                                    foreach ($namaBulan as $nomor => $nama) :
                                    ?>
                                        <option value="<?= $nomor; ?>" <?= $nomor === $bulan ? 'selected' : ''; ?>><?= esc($nama); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 form-group mb-2">
                                <label for="filter-tahun">Tahun</label>
                                <select id="filter-tahun" class="form-control">
                                    <?php for ($year = (int) date('Y') - 5; $year <= (int) date('Y') + 1; $year++) : ?>
                                        <option value="<?= $year; ?>" <?= $year === $tahun ? 'selected' : ''; ?>><?= $year; ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-2 form-group mb-2">
                                <button type="button" class="btn btn-outline-primary" id="btn-filter-gaji">
                                    <i class="mdi mdi-filter"></i> Filter
                                </button>
                            </div>
                            <div class="col-md-6 form-group mb-2 text-md-right">
                                <button type="button" class="btn btn-primary" id="btn-generate-gaji">
                                    <i class="mdi mdi-plus"></i> Generate Gaji Periode Ini
                                </button>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-xl-3 col-md-6">
                                <div class="card payroll-card payroll-summary mb-3">
                                    <div class="card-body">
                                        <div class="summary-label">Total Anggaran Gaji</div>
                                        <div class="summary-value" id="summary-anggaran">Rp 0</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6">
                                <div class="card payroll-card payroll-summary paid mb-3">
                                    <div class="card-body">
                                        <div class="summary-label">Sudah Dibayar</div>
                                        <div class="summary-value" id="summary-dibayar">Rp 0</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6">
                                <div class="card payroll-card payroll-summary unpaid mb-3">
                                    <div class="card-body">
                                        <div class="summary-label">Belum Dibayar</div>
                                        <div class="summary-value" id="summary-belum-dibayar">Rp 0</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-xl-3 col-md-6">
                                <div class="card payroll-card payroll-summary people mb-3">
                                    <div class="card-body">
                                        <div class="summary-label">Total Karyawan</div>
                                        <div class="summary-value" id="summary-karyawan">0</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card payroll-card mb-4">
                            <div class="card-body">
                                <h4 class="mt-0 header-title">Rincian Gaji</h4>
                                <div class="table-responsive">
                                    <table id="payroll-table" class="table table-striped table-bordered dt-responsive nowrap" style="width:100%">
                                        <thead>
                                            <tr>
                                                <th>No</th>
                                                <th>Nama Karyawan</th>
                                                <th>Gaji Pokok</th>
                                                <th>Tunjangan</th>
                                                <th>Insentif</th>
                                                <th>Lembur</th>
                                                <th>Potongan</th>
                                                <th>PPH</th>
                                                <th>Total Gaji</th>
                                                <th>Status Pembayaran</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody></tbody>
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

    <div class="modal fade" id="edit-gaji-modal" tabindex="-1" role="dialog" aria-labelledby="edit-gaji-title" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form id="form-edit-gaji" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="edit-gaji-title">Edit Rincian Gaji</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="edit-id-gaji">
                    <div class="form-group">
                        <label>Karyawan</label>
                        <input type="text" class="form-control" id="edit-nama-karyawan" readonly>
                    </div>
                    <div class="form-group">
                        <label>Jabatan / Departemen</label>
                        <input type="text" class="form-control" id="edit-jabatan" readonly>
                    </div>
                    <div class="form-group">
                        <label>Gaji Pokok</label>
                        <input type="text" class="form-control" id="edit-gaji-pokok" readonly>
                    </div>
                    <div class="form-group">
                        <label for="edit-tunjangan">Tunjangan</label>
                        <input type="number" min="0" step="0.01" class="form-control" id="edit-tunjangan" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-insentif">Insentif (Rp)</label>
                        <input type="number" min="0" step="0.01" class="form-control" id="edit-insentif" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-lembur">Lembur</label>
                        <input type="number" min="0" step="0.01" class="form-control" id="edit-lembur" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-potongan">Potongan</label>
                        <input type="number" min="0" step="0.01" class="form-control" id="edit-potongan" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-pph">Potongan PPH (Rp)</label>
                        <input type="number" min="0" step="0.01" class="form-control" id="edit-pph" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-keterangan">Keterangan</label>
                        <textarea maxlength="255" class="form-control" id="edit-keterangan" rows="2"></textarea>
                    </div>
                    <div class="form-group mb-0">
                        <label>Total Gaji (Take Home Pay)</label>
                        <input type="text" class="form-control font-weight-bold" id="edit-total-gaji" readonly>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-primary" id="btn-simpan-edit-gaji">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade" id="pay-gaji-modal" tabindex="-1" role="dialog" aria-labelledby="pay-gaji-title" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <form id="form-pay-gaji" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="pay-gaji-title">Konfirmasi Pembayaran Gaji</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" id="pay-id-gaji">
                    <p class="mb-3">Catat pembayaran untuk <strong id="pay-nama-karyawan"></strong>.</p>
                    <div class="form-group mb-0">
                        <label for="pay-tanggal">Tanggal Bayar</label>
                        <input type="date" class="form-control" id="pay-tanggal" value="<?= date('Y-m-d'); ?>" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Konfirmasi Pembayaran</button>
                </div>
            </form>
        </div>
    </div>

    <?= $this->include('layout/footer_js'); ?>
    <script>
        window.payrollConfig = {
            baseUrl: <?= json_encode(base_url('karyawan/gaji')); ?>,
            bulan: <?= (int) $bulan; ?>,
            tahun: <?= (int) $tahun; ?>
        };
    </script>
    <script src="/assets/js/penggajian.js"></script>
</body>

</html>