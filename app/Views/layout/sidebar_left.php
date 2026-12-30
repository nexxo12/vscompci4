<!-- ========== Left Sidebar Start ========== -->
<?php $sidebarIsSuper = strtolower(trim((string) session()->get('LEVEL'))) === 'super'; ?>
<div class="left side-menu">
    <button type="button" class="button-menu-mobile button-menu-mobile-topbar open-left waves-effect">
        <i class="ion-close"></i>
    </button>

    <!-- LOGO -->
    <div class="topbar-left">
        <div class="text-center">
            <a href="/" class="logo">VSKomputer</a>
            <!-- <a href="index.html" class="logo"><img src="assets/images/logo.png" height="24" alt="logo"></a> -->
        </div>
    </div>

    <div class="sidebar-inner slimscrollleft">

        <div id="sidebar-menu">
            <ul>
                <li class="menu-title">Main</li>

                <li>
                    <a href="/" class="waves-effect">
                        <i class="mdi mdi-airplay"></i>
                        <span> Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="/pembelian" class="waves-effect">
                        <i class="mdi mdi-cart-arrow-down"></i>
                        <span>Pembelian</span>
                    </a>
                </li>
                <li class="has_sub">
                    <a href="javascript:void(0);" class="waves-effect"><i class="dripicons-swap"></i><span> Transaksi </span> <span class="float-right"><i class="mdi mdi-chevron-right"></i></span></a>
                    <ul class="list-unstyled">
                        <li><a href="/transaksi/penjualan"><i class="mdi mdi-point-of-sale"></i>Penjualan</a></li>
                        <li><a href="/transaksi/proforma"><i class="mdi mdi-invoice-plus"></i>Proforma Invoice</a></li>
                        <li><a href="/transaksi/suratjalan"><i class="mdi mdi-truck-delivery"></i>Surat Jalan</a></li>
                    </ul>
                </li>

                <li class="has_sub">
                    <a href="javascript:void(0);" class="waves-effect"><i class="mdi mdi-shield-check"></i><span> Purnajual </span> <span class="float-right"><i class="mdi mdi-chevron-right"></i></span></a>
                    <ul class="list-unstyled">
                        <li><a href="/purnajual/return_service"><i class="mdi mdi-wrench"></i>Return / Service</a></li>
                        <li><a href="/purnajual/garansi"><i class="mdi mdi-timer"></i>Garansi</a></li>
                    </ul>
                </li>

            </ul>
            <hr>
            <ul>
                <li class="menu-title">Master</li>
                <li>
                    <a href="/master_barang" class="waves-effect">
                        <i class="mdi mdi-package"></i>
                        <span>Master Barang</span>
                    </a>
                </li>
                <?php if ($sidebarIsSuper) : ?>
                <li>
                    <a href="/katalog-website" class="waves-effect">
                        <i class="mdi mdi-web"></i>
                        <span>Katalog Website</span>
                    </a>
                </li>
                <?php endif; ?>
                <li>
                    <a href="/master_customer" class="waves-effect">
                        <i class="mdi mdi-account-multiple-plus"></i>
                        <span>Master Customer</span>
                    </a>
                </li>
                <li>
                    <a href="/master_supplier" class="waves-effect">
                        <i class="mdi mdi-truck-delivery"></i>
                        <span>Master Supplier</span>
                    </a>
                </li>
                <li>
                    <a href="/master-gudang" class="waves-effect">
                        <i class="mdi mdi-warehouse"></i>
                        <span>Master Gudang</span>
                    </a>
                </li>
                <li>
                    <a href="/kartu-stok" class="waves-effect">
                        <i class="mdi mdi-clipboard-list"></i>
                        <span>Kartu Stok</span>
                    </a>
                </li>
                <li>
                    <a href="/stock-opname" class="waves-effect">
                        <i class="mdi mdi-clipboard-check"></i>
                        <span>Stock Opname</span>
                    </a>
                </li>
            </ul>
            <hr>
            <ul>
                <li class="menu-title">Finance</li>
                <?php if ($sidebarIsSuper) : ?>
                <li class="has_sub">
                    <a href="javascript:void(0);" class="waves-effect"><i class="mdi mdi-account-multiple"></i> <span> Karyawan </span> <span class="float-right"><i class="mdi mdi-chevron-right"></i></span></a>
                    <ul class="list-unstyled">
                        <li><a href="/karyawan/pengaturan"><i class="mdi mdi-account-settings-variant"></i>Pengaturan</a></li>
                        <li><a href="/karyawan/gaji"><i class="mdi mdi-cash-usd"></i>Gaji</a></li>
                    </ul>
                </li>
                <?php endif; ?>
                <li class="has_sub">
                    <a href="javascript:void(0);" class="waves-effect"><i class="mdi mdi-book-open-page-variant"></i> <span> Laporan </span> <span class="float-right"><i class="mdi mdi-chevron-right"></i></span></a>
                    <ul class="list-unstyled">
                        <li><a href="/laporan/penjualan"><i class="mdi mdi-currency-usd"></i>Penjualan</a></li>
                        <?php if ($sidebarIsSuper) : ?>
                        <li><a href="/laporan/pembelian"><i class="mdi mdi-currency-usd"></i>Pembelian</a></li>
                        <li><a href="/laporan/buku_kas"><i class="mdi mdi-book-open-variant"></i>Buku Kas</a></li>
                        <li><a href="/laporan/neraca"><i class="mdi mdi-scale-balance"></i>Neraca (demo)</a></li>
                        <li><a href="/laporan/laba"><i class="mdi mdi-currency-usd"></i>Laba</a></li>
                        <?php endif; ?>
                    </ul>
                </li>
            </ul>
            <?php if ($sidebarIsSuper) : ?>
            <hr>
            <ul>
                <li class="menu-title">Pengaturan Sistem</li>
                <li><a href="/sistem/audit-log" class="waves-effect"><i class="mdi mdi-history"></i><span> Log Aktivitas</span></a></li>
                <li><a href="/sistem/kunci-periode" class="waves-effect"><i class="mdi mdi-lock-clock"></i><span> Kunci Periode</span></a></li>
            </ul>
            <?php endif; ?>

        </div>
        <div class="clearfix"></div>
    </div> <!-- end sidebarinner -->
</div>
<!-- Left Sidebar End -->