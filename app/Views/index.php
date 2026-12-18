<?php

/**
 * @var string $tittle
 * @var string $totalsupplier
 * @var string $totalbarang
 * @var array $dashboardMetricValues
 * @var array $dashboardMetricTrends
 * @var int $dashboardOrderCount
 * @var array $dashboardTrendLabels
 * @var array $dashboardTrendRevenue
 * @var array $dashboardTrendProfit
 * @var array $dashboardYearlyProfitLabels
 * @var array $dashboardYearlyProfitValues
 * @var array $dashboardChannelRevenue
 * @var array $dashboardLowStockItems
 * @var array $dashboardTopSellingItems
 * @var float $dashboardCashBalance
 * @var float $dashboardMonthlyRevenue
 * @var float $dashboardEstimatedTax
 */
$dashboardIsKasir = strtolower(trim((string) session()->get('LEVEL'))) === 'kasir';
if ($dashboardIsKasir) {
    $dashboardNowWib = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    $dashboardHour = (int) $dashboardNowWib->format('G');
    $dashboardGreeting = $dashboardHour >= 4 && $dashboardHour < 11
        ? 'Selamat Pagi'
        : ($dashboardHour < 15 && $dashboardHour >= 11
            ? 'Selamat Siang'
            : ($dashboardHour < 19 && $dashboardHour >= 15 ? 'Selamat Sore' : 'Selamat Malam'));
    $dashboardDate = $dashboardNowWib->format('d-m-Y');
    $dashboardName = (string) session()->get('NAMA_LOGIN');
}
?>
<!DOCTYPE html>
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
                                            <li class="breadcrumb-item"><a href="#">VSKomputer</a></li>
                                            <li class="breadcrumb-item active">Dashboard</li>
                                        </ol>
                                    </div>
                                    <h4 class="page-title">Dashboard</h4>
                                </div>
                            </div>
                        </div>
                        <!-- end page title end breadcrumb -->

                        <?php if (session()->getFlashdata('warning')) : ?>
                            <div class="alert alert-warning"><?= esc(session()->getFlashdata('warning')); ?></div>
                        <?php endif; ?>
                        <?php if (session()->getFlashdata('success')) : ?>
                            <div class="alert alert-success"><?= esc(session()->getFlashdata('success')); ?></div>
                        <?php endif; ?>

                        <?php if (!empty($dashboardIsKasir)) : ?>
                            <div class="row justify-content-center">
                                <div class="col-lg-8">
                                    <div class="card m-b-30 text-center">
                                        <div class="card-body py-5">
                                            <i class="mdi mdi-hand-wave-outline text-primary" style="font-size: 3rem;"></i>
                                            <h3 class="mt-3"><?= esc($dashboardGreeting); ?>, <?= esc($dashboardName); ?></h3>
                                            <p class="mb-0 text-muted">Hari ini <?= esc($dashboardDate); ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php else : ?>
                        <div class="row">
                            <!-- Column -->
                            <div class="col-md-6 col-lg-6 col-xl-3">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <div class="d-flex flex-row">
                                            <div class="col-3 align-self-center">
                                                <div class="round">
                                                    <i class="mdi mdi-basket"></i>
                                                </div>
                                            </div>
                                            <div class="col-6 align-self-center text-center">
                                                <div class="m-l-10">
                                                    <h5 class="mt-0 round-inner"><?= number_format($dashboardMetricValues['total_sales'], 0, ',', '.'); ?></h5>
                                                    <p class="mb-0 text-muted">Total Penjualan <?= date('M'); ?></p>
                                                </div>
                                            </div>
                                            <div class="col-3 align-self-end align-self-center">
                                                <h6 class="m-0 float-right text-center <?= esc($dashboardMetricTrends['total_sales']['class']); ?>" title="Dibandingkan periode yang sama bulan lalu">
                                                    <i class="mdi <?= esc($dashboardMetricTrends['total_sales']['icon']); ?>"></i>
                                                    <span><?= esc($dashboardMetricTrends['total_sales']['label']); ?></span>
                                                </h6>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Column -->
                            <!-- Column -->
                            <div class="col-md-6 col-lg-6 col-xl-3">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <div class="d-flex flex-row">
                                            <div class="col-3 align-self-center">
                                                <div class="round">
                                                    <i class="mdi mdi-cash-multiple"></i>
                                                </div>
                                            </div>
                                            <div class="col-6 text-center align-self-center">
                                                <div class="m-l-10 ">
                                                    <h5 class="mt-0 round-inner">
                                                        <?= number_format($dashboardMetricValues['gross_profit'], 0, ',', '.'); ?>
                                                    </h5>
                                                    <p class="mb-0 text-muted">Total Laba Kotor <?= date('M'); ?></p>
                                                </div>
                                            </div>
                                            <div class="col-3 align-self-end align-self-center">
                                                <h6 class="m-0 float-right text-center <?= esc($dashboardMetricTrends['gross_profit']['class']); ?>" title="Dibandingkan periode yang sama bulan lalu">
                                                    <i class="mdi <?= esc($dashboardMetricTrends['gross_profit']['icon']); ?>"></i>
                                                    <span><?= esc($dashboardMetricTrends['gross_profit']['label']); ?></span>
                                                </h6>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Column -->
                            <!-- Column -->
                            <div class="col-md-6 col-lg-6 col-xl-3">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <div class="d-flex flex-row">
                                            <div class="col-3 align-self-center">
                                                <div class="round ">
                                                    <i class="mdi mdi-basket"></i>
                                                </div>
                                            </div>
                                            <div class="col-6 align-self-center text-center">
                                                <div class="m-l-10 ">
                                                    <h5 class="mt-0 round-inner"><?= number_format($dashboardMetricValues['purchase_total'], 0, ',', '.'); ?></h5>
                                                    <p class="mb-0 text-muted">Total Pembelian <?= date('M'); ?></p>
                                                </div>
                                            </div>
                                            <div class="col-3 align-self-end align-self-center">
                                                <h6 class="m-0 float-right text-center <?= esc($dashboardMetricTrends['purchase_total']['class']); ?>" title="Dibandingkan periode yang sama bulan lalu">
                                                    <i class="mdi <?= esc($dashboardMetricTrends['purchase_total']['icon']); ?>"></i>
                                                    <span><?= esc($dashboardMetricTrends['purchase_total']['label']); ?></span>
                                                </h6>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Column -->
                            <!-- Column -->
                            <div class="col-md-6 col-lg-6 col-xl-3">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <div class="d-flex flex-row">
                                            <div class="col-3 align-self-center">
                                                <div class="round">
                                                    <i class="mdi mdi-rocket"></i>
                                                </div>
                                            </div>
                                            <div class="col-6 align-self-center text-center">
                                                <div class="m-l-10">
                                                    <h5 class="mt-0 round-inner"><?= number_format($dashboardMetricValues['admin_deduction'], 0, ',', '.'); ?></h5>
                                                    <p class="mb-0 text-muted">Total Potongan Admin <?= date('M'); ?></p>
                                                </div>
                                            </div>
                                            <div class="col-3 align-self-end align-self-center">
                                                <h6 class="m-0 float-right text-center <?= esc($dashboardMetricTrends['admin_deduction']['class']); ?>" title="Dibandingkan periode yang sama bulan lalu">
                                                    <i class="mdi <?= esc($dashboardMetricTrends['admin_deduction']['icon']); ?>"></i>
                                                    <span><?= esc($dashboardMetricTrends['admin_deduction']['label']); ?></span>
                                                </h6>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Column -->
                        </div>
                        <!-- end row -->


                        <div class="row">
                            <!-- Column -->
                            <div class="col-md-6 col-lg-6 col-xl-3">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <div class="d-flex flex-row">
                                            <div class="col-3 align-self-center">
                                                <div class="round">
                                                    <i class="mdi mdi-basket"></i>
                                                </div>
                                            </div>
                                            <div class="col-6 align-self-center text-center">
                                                <div class="m-l-10">
                                                    <h5 class="mt-0 round-inner"><?= number_format($dashboardMetricValues['net_profit'], 0, ',', '.'); ?></h5>
                                                    <p class="mb-0 text-muted">Total Laba Bersih <?= date('M'); ?></p>
                                                </div>
                                            </div>
                                            <div class="col-3 align-self-end align-self-center">
                                                <h6 class="m-0 float-right text-center <?= esc($dashboardMetricTrends['net_profit']['class']); ?>" title="Dibandingkan periode yang sama bulan lalu">
                                                    <i class="mdi <?= esc($dashboardMetricTrends['net_profit']['icon']); ?>"></i>
                                                    <span><?= esc($dashboardMetricTrends['net_profit']['label']); ?></span>
                                                </h6>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Column -->
                            <!-- Column -->
                            <div class="col-md-6 col-lg-6 col-xl-3">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <div class="d-flex flex-row">
                                            <div class="col-3 align-self-center">
                                                <div class="round">
                                                    <i class="mdi mdi-cash-multiple"></i>
                                                </div>
                                            </div>
                                            <div class="col-9 text-center align-self-center">
                                                <div class="m-l-10 ">
                                                    <h5 class="mt-0 round-inner"><?= $totalsupplier; ?></h5>
                                                    <p class="mb-0 text-muted">Total Supplier</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Column -->
                            <!-- Column -->
                            <div class="col-md-6 col-lg-6 col-xl-3">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <div class="d-flex flex-row">
                                            <div class="col-3 align-self-center">
                                                <div class="round ">
                                                    <i class="mdi mdi-basket"></i>
                                                </div>
                                            </div>
                                            <div class="col-9 align-self-center text-center">
                                                <div class="m-l-10 ">
                                                    <h5 class="mt-0 round-inner"><?= $totalbarang; ?></h5>
                                                    <p class="mb-0 text-muted">Total Barang</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Column -->
                            <!-- Column -->
                            <div class="col-md-6 col-lg-6 col-xl-3">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <div class="d-flex flex-row">
                                            <div class="col-3 align-self-center">
                                                <div class="round">
                                                    <i class="mdi mdi-rocket"></i>
                                                </div>
                                            </div>
                                            <div class="col-9 align-self-center text-center">
                                                <div class="m-l-10">
                                                    <h5 class="mt-0 round-inner"><?= number_format((int) $dashboardOrderCount, 0, ',', '.'); ?></h5>
                                                    <p class="mb-0 text-muted">Total Order <?= date('M'); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <!-- Column -->
                        </div>
                        <!-- end row -->

                        <div class="row">
                            <div class="col-lg-8">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <h4 class="mt-0 header-title">Tren Omzet vs Laba Bersih</h4>
                                        <p class="text-muted mb-3">Penjualan harian bulan <?= date('F Y'); ?></p>
                                        <div style="height: 300px;">
                                            <canvas id="dashboard-sales-trend" aria-label="Grafik tren omzet dan laba bersih" role="img"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-4">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <h4 class="mt-0 header-title">Kontribusi per Channel</h4>
                                        <p class="text-muted mb-3">Omzet bulan <?= date('F Y'); ?></p>
                                        <div style="height: 300px;">
                                            <canvas id="dashboard-channel-share" aria-label="Grafik kontribusi omzet per channel" role="img"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <h4 class="mt-0 header-title">Total Laba Bersih per Bulan</h4>
                                        <p class="text-muted mb-3">Januari–Desember <?= date('Y'); ?></p>
                                        <div style="height: 300px;">
                                            <canvas id="dashboard-yearly-profit" aria-label="Grafik total laba bersih bulanan tahun berjalan" role="img"></canvas>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <div>
                                                <h4 class="mt-0 header-title mb-1">Peringatan Stok Menipis</h4>
                                                <p class="text-muted mb-0">Barang dengan stok tepat 1 unit</p>
                                            </div>
                                            <a href="/pembelian" class="btn btn-primary btn-sm">
                                                <i class="mdi mdi-cart-plus"></i> Form Pembelian
                                            </a>
                                        </div>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-hover mb-0" id="dashboard-low-stock-table">
                                                <thead>
                                                    <tr>
                                                        <th>Nama Barang</th>
                                                        <th>Stok</th>
                                                        <th>Satuan</th>
                                                        <th>Kode Barang</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($dashboardLowStockItems as $item) : ?>
                                                        <tr>
                                                            <td><?= esc($item['NAMA_BARANG'] ?? '-'); ?></td>
                                                            <td><span class="badge badge-danger"><?= esc((string) ($item['STOK'] ?? 0)); ?></span></td>
                                                            <td><?= esc($item['SATUAN'] ?? '-'); ?></td>
                                                            <td><?= esc($item['ID_BARANG'] ?? '-'); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-lg-6">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <h4 class="mt-0 header-title">Top 5 Barang Terlaris Bulan Ini</h4>
                                        <p class="text-muted mb-3">Berdasarkan kuantitas terjual bulan <?= date('F Y'); ?></p>
                                        <div class="table-responsive">
                                            <table class="table table-sm table-hover mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>#</th>
                                                        <th>Nama Barang</th>
                                                        <th class="text-right">Kuantitas Terjual</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if (empty($dashboardTopSellingItems)) : ?>
                                                        <tr>
                                                            <td colspan="3" class="text-center text-muted">Belum ada data penjualan bulan ini.</td>
                                                        </tr>
                                                    <?php else : ?>
                                                        <?php foreach ($dashboardTopSellingItems as $index => $item) : ?>
                                                            <tr>
                                                                <td><?= $index + 1; ?></td>
                                                                <td><?= esc($item['NAMA_BARANG'] ?? '-'); ?></td>
                                                                <td class="text-right"><?= number_format((float) ($item['jumlah_terjual'] ?? 0), 0, ',', '.'); ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-6">
                                <div class="card m-b-30">
                                    <div class="card-body">
                                        <h4 class="mt-0 header-title">Ringkasan Kas & Pajak</h4>
                                        <div class="row mt-4">
                                            <div class="col-sm-6 mb-3">
                                                <div class="text-muted">Saldo Kas Aktif</div>
                                                <h4 class="mt-1 mb-0">Rp <?= number_format($dashboardCashBalance, 0, ',', '.'); ?></h4>
                                            </div>
                                            <div class="col-sm-6 mb-3">
                                                <div class="text-muted">Estimasi PPh Final UMKM (0,5%)</div>
                                                <h4 class="mt-1 mb-0 text-primary">Rp <?= number_format($dashboardEstimatedTax, 0, ',', '.'); ?></h4>
                                            </div>
                                        </div>
                                        <hr>
                                        <p class="text-muted mb-0">
                                            Estimasi pajak dihitung dari omzet bruto CASH bulan berjalan
                                            (Rp <?= number_format($dashboardMonthlyRevenue, 0, ',', '.'); ?>).
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                    </div> <!-- Page content Wrapper -->

                </div> <!-- content -->

                <?= $this->include('layout/footerc'); ?>

            </div>
            <!-- End Right content here -->

        </div>
        <!-- END wrapper -->
        <?= $this->include('layout/footer_js'); ?>
        <?php if (empty($dashboardIsKasir)) : ?>
        <script>
            $('#dashboard-low-stock-table').DataTable({
                paging: true,
                pageLength: 5,
                lengthChange: false,
                searching: false,
                ordering: false,
                info: false,
                language: {
                    emptyTable: 'Tidak ada barang dengan stok menipis.',
                    paginate: {
                        previous: 'Sebelumnya',
                        next: 'Berikutnya'
                    }
                }
            });
        </script>
        <script src="/assets/plugins/chart.js/Chart.bundle.js"></script>
        <script>
            (function() {
                var chartLabels = <?= json_encode($dashboardTrendLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
                var revenueData = <?= json_encode($dashboardTrendRevenue, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
                var profitData = <?= json_encode($dashboardTrendProfit, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
                var yearlyProfitLabels = <?= json_encode($dashboardYearlyProfitLabels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
                var yearlyProfitData = <?= json_encode($dashboardYearlyProfitValues, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
                var channelLabels = <?= json_encode(array_keys($dashboardChannelRevenue), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
                var channelData = <?= json_encode(array_values($dashboardChannelRevenue), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
                var currency = function(value) {
                    return 'Rp ' + Number(value).toLocaleString('id-ID');
                };

                new Chart(document.getElementById('dashboard-sales-trend'), {
                    type: 'line',
                    data: {
                        labels: chartLabels,
                        datasets: [{
                            label: 'Omzet',
                            data: revenueData,
                            borderColor: '#4e73df',
                            backgroundColor: 'rgba(78, 115, 223, 0.12)',
                            fill: true,
                            lineTension: 0.25
                        }, {
                            label: 'Laba Bersih',
                            data: profitData,
                            borderColor: '#1cc88a',
                            backgroundColor: 'rgba(28, 200, 138, 0.08)',
                            fill: true,
                            lineTension: 0.25
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        tooltips: {
                            callbacks: {
                                label: function(item, data) {
                                    return data.datasets[item.datasetIndex].label + ': ' + currency(item.yLabel);
                                }
                            }
                        },
                        scales: {
                            yAxes: [{
                                ticks: {
                                    beginAtZero: true,
                                    callback: currency
                                }
                            }]
                        }
                    }
                });

                new Chart(document.getElementById('dashboard-channel-share'), {
                    type: 'doughnut',
                    data: {
                        labels: channelLabels,
                        datasets: [{
                            data: channelData,
                            backgroundColor: ['#4e73df', '#f6c23e', '#1cc88a'],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        legend: {
                            position: 'bottom'
                        },
                        tooltips: {
                            callbacks: {
                                label: function(item, data) {
                                    var value = Number(data.datasets[0].data[item.index]) || 0;
                                    var total = data.datasets[0].data.reduce(function(sum, current) {
                                        return sum + Number(current || 0);
                                    }, 0);
                                    var percentage = total ? (value / total * 100).toFixed(1) : '0.0';
                                    return data.labels[item.index] + ': ' + currency(value) + ' (' + percentage + '%)';
                                }
                            }
                        }
                    }
                });

                new Chart(document.getElementById('dashboard-yearly-profit'), {
                    type: 'bar',
                    data: {
                        labels: yearlyProfitLabels,
                        datasets: [{
                            label: 'Laba Bersih',
                            data: yearlyProfitData,
                            backgroundColor: 'rgba(28, 200, 138, 0.75)',
                            borderColor: '#1cc88a',
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        tooltips: {
                            callbacks: {
                                label: function(item) {
                                    return 'Laba Bersih: ' + currency(item.yLabel);
                                }
                            }
                        },
                        scales: {
                            yAxes: [{
                                ticks: {
                                    beginAtZero: true,
                                    callback: currency
                                }
                            }]
                        }
                    }
                });
            })();
        </script>
        <?php endif; ?>
</body>

</html>