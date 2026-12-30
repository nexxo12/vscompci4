<?php

namespace Config;

// Create a new instance of our RouteCollection class.
$routes = Services::routes();

// Load the system's routing file first, so that the app and ENVIRONMENT
// can override as needed.
if (file_exists(SYSTEMPATH . 'Config/Routes.php')) {
	require SYSTEMPATH . 'Config/Routes.php';
}

/**
 * --------------------------------------------------------------------
 * Router Setup
 * --------------------------------------------------------------------
 */
$routes->setDefaultNamespace('App\Controllers');
$routes->setDefaultController('Home');
$routes->setDefaultMethod('index');
$routes->setTranslateURIDashes(false);
$routes->set404Override();
$routes->setAutoRoute(true);

/*
 * --------------------------------------------------------------------
 * Route Definitions
 * --------------------------------------------------------------------
 */

// We get a performance increase by specifying the default
// route since we don't have to scan directories.

// Route yang WAJIB login (Diproteksi Filter)
$routes->group('', ['filter' => 'auth'], function ($routes) {
	$routes->get('/', 'Home::index');
	$routes->get('/dashboard', 'Home::index');
	$routes->get('/sistem/audit-log', 'SystemSettings::auditLog');
	$routes->get('/sistem/audit-log/(:num)', 'SystemSettings::detail/$1');
	$routes->get('/sistem/kunci-periode', 'SystemSettings::closingPeriods');
	$routes->post('/sistem/kunci-periode', 'SystemSettings::lockPeriod');
	$routes->post('/sistem/kunci-periode/(:num)/toggle', 'SystemSettings::togglePeriod/$1');
	$routes->get('/master-gudang', 'MasterGudang::index');
	$routes->get('/kartu-stok', 'KartuStok::index');
	$routes->get('/stock-opname', 'KartuStok::opname');
	$routes->get('/stock-opname/buat', 'KartuStok::createOpname');
	$routes->post('/stock-opname/simpan', 'KartuStok::saveOpname');
	$routes->get('/stock-opname/(:num)', 'KartuStok::detailOpname/$1');
	$routes->post('/stock-opname/(:num)/approve', 'KartuStok::approveOpname/$1');
	$routes->post('/stock-opname/(:num)/reject', 'KartuStok::rejectOpname/$1');
	$routes->post('/master-gudang/stok', 'MasterGudang::stokData');
	$routes->post('/master-gudang/retur', 'MasterGudang::returData');
	$routes->post('/master-gudang/mutasi', 'MasterGudang::mutasiData');
	$routes->post('/master-gudang/cari-barang', 'MasterGudang::cariBarang');
	$routes->post('/master-gudang/sinkronisasi-stok', 'MasterGudang::sinkronisasiStok');
	$routes->get('/master-gudang/mutasi/cetak/(:segment)', 'MasterGudang::cetakTandaTerima/$1');
	$routes->post('/master-gudang/simpan-mutasi', 'MasterGudang::simpanMutasi');
	$routes->post('/master-gudang/inventaris/data', 'MasterGudang::inventarisData');
	$routes->post('/master-gudang/inventaris/edit', 'MasterGudang::editInventaris');
	$routes->post('/master-gudang/inventaris/dispose', 'MasterGudang::disposeInventaris');
	$routes->post('/master-gudang/inventaris/saldo-awal', 'MasterGudang::saldoAwalInventaris');
	$routes->get('/master-gudang/inventaris/cetak/(:num)', 'MasterGudang::cetakAset/$1');
	$routes->get('/transaksi/penjualan', 'Transaksi::penjualan');
	$routes->get('/transaksi/proforma', 'Transaksi::proforma');
	$routes->get('/transaksi/suratjalan/export-service-proses', 'Transaksi::exportSuratJalanServiceProses');
	$routes->get('/master_customer', 'Master::customer');
	$routes->get('/master_supplier', 'Master::supplier');
	$routes->get('/laporan/penjualan', 'Finance::laporan_penjualan');
	$routes->get('/purnajual/garansi', 'Transaksi::garansi');
	$routes->post('/transaksi/set_garansi_masal', 'Transaksi::set_garansi_masal');
	$routes->get('/pembelian', 'Transaksi::pembelian');
	$routes->get('/laporan/pembelian', 'Finance::laporanbl');
	$routes->get('/laporan/laba', 'Finance::laba');
	$routes->get('/laporan/buku_kas', 'Finance::buku_kas');
	$routes->get('/laporan/penjualan', 'Finance::view_invoice');
	$routes->get('/laporan/neraca', 'Neraca::neraca');
	$routes->post('/finance/addnewKaryawan', 'Finance::addnewKaryawan');
	$routes->get('/finance/showdatakaryawan', 'Finance::showdatakaryawan');
	$routes->get('/finance/karyawan/(:num)', 'Finance::getKaryawan/$1');
	$routes->post('/finance/karyawan/(:num)/edit', 'Finance::updateKaryawan/$1');
	$routes->post('/finance/delete_karyawan', 'Finance::delete_karyawan');
	$routes->post('/finance/addnewJabatan', 'Finance::addnewJabatan');
	$routes->get('/finance/showdatajabatan', 'Finance::showdatajabatan');
	$routes->get('/finance/jabatan/(:num)', 'Finance::getJabatan/$1');
	$routes->post('/finance/jabatan/(:num)/edit', 'Finance::updateJabatan/$1');
	$routes->post('/finance/delete_jabatan', 'Finance::delete_jabatan');
	$routes->get('/transaksi/penjualan/addbarang', 'Transaksi::addbarang');
	$routes->get('/laporan/penjualan/delete-invoice/(:segment)', 'Finance::deleteInvoicePenjualan/$1');
	$routes->get('/transaksi/pembelian/deletePembelian/(:segment)', 'Transaksi::deletePembelian/$1');
	$routes->get('/master_customer', 'Master::customer');
	$routes->get('/master_supplier', 'Master::supplier');

	$routes->get('neraca', 'Neraca::index');
	$routes->post('neraca/preview_otomatis', 'Neraca::preview_otomatis');
	$routes->post('neraca/simpan', 'Neraca::simpan');
	$routes->post('neraca/viewdata_neraca', 'Neraca::viewdata_neraca');
	$routes->post('neraca/hapus', 'Neraca::hapus');
	$routes->get('neraca/cetak/(:num)', 'Neraca::cetak/$1');
	// Tambahkan route admin lainnya di sini...
});
$routes->get('/laporan/pembelian/ringkasan', 'Finance::ringkasanPembelian');
$routes->get('/login', 'Auth::index');
$routes->post('Auth/login', 'Auth::proses_login');
$routes->get('Auth/logout', 'Auth::logout');

$routes->group('user', ['filter' => 'auth'], function ($routes) {
	$routes->get('detail', 'UserManagement::detail');
	$routes->get('setting', 'UserManagement::setting', ['filter' => 'super']);
	$routes->post('create', 'UserManagement::create', ['filter' => 'super']);
	$routes->post('update', 'UserManagement::update', ['filter' => 'super']);
	$routes->post('delete', 'UserManagement::delete', ['filter' => 'super']);
});

$routes->get('/transaksi/penjualan/print/(:segment)', 'Transaksi::printnota/$1');
$routes->get('/transaksi/suratjalan/printsurat/(:segment)', 'Transaksi::printsurat/$1');
$routes->get('/transaksi/suratjalan/printpengiriman/(:segment)', 'Transaksi::printSuratPengiriman/$1');
$routes->get('/transaksi/return_service/print/(:segment)', 'Transaksi::printreturn/$1');
$routes->get('/purnajual/return_service', 'Transaksi::serviceReturn');
$routes->get('/transaksi/suratjalan', 'Transaksi::suratJalan');
$routes->get('/Transaksi/view_invoice_suratjalan', 'Transaksi::view_invoice_suratjalan');
$routes->get('/Transaksi/detail_invoice_suratjalan', 'Transaksi::detail_invoice_suratjalan');
$routes->post('/Transaksi/saveSuratJalanPengiriman', 'Transaksi::saveSuratJalanPengiriman');
$routes->get('/Transaksi/view_daftar_suratjalan', 'Transaksi::view_daftar_suratjalan');

$routes->get('/master_barang', 'Master::barang');

$routes->group('katalog-website', ['filter' => 'super'], function ($routes) {
	$routes->get('/', 'KatalogWebsite::index');
	$routes->get('baru', 'KatalogWebsite::form');
	$routes->get('edit/(:num)', 'KatalogWebsite::form/$1');
	$routes->post('simpan', 'KatalogWebsite::save');
	$routes->post('simpan/(:num)', 'KatalogWebsite::save/$1');
	$routes->post('kategori', 'KatalogWebsite::saveCategory');
	$routes->post('kategori/(:num)', 'KatalogWebsite::saveCategory/$1');
});

$routes->group('', ['filter' => 'auth'], function ($routes) {
	$routes->get('/karyawan', 'Finance::index');
	$routes->get('/karyawan/pengaturan', 'Finance::setting');
	$routes->get('/karyawan/gaji', 'Penggajian::index');
	$routes->get('/karyawan/gaji/data', 'Penggajian::data');
	$routes->post('/karyawan/gaji/generate', 'Penggajian::generate');
	$routes->get('/karyawan/gaji/(:num)', 'Penggajian::detail/$1');
	$routes->post('/karyawan/gaji/(:num)/edit', 'Penggajian::update/$1');
	$routes->post('/karyawan/gaji/(:num)/bayar', 'Penggajian::pay/$1');
	$routes->post('/karyawan/gaji/(:num)/batal-bayar', 'Penggajian::cancelPayment/$1');
	$routes->post('/karyawan/gaji/(:num)/hapus', 'Penggajian::delete/$1');
	$routes->get('/karyawan/gaji/slip/(:num)', 'Penggajian::slip/$1');
});

$routes->get('/transaksi/liveOrder', 'Transaksi::liveOrder');

/*
 * --------------------------------------------------------------------
 * Additional Routing
 * --------------------------------------------------------------------
 *
 * There will often be times that you need additional routing and you
 * need it to be able to override any defaults in this file. Environment
 * based routes is one such time. require() additional route files here
 * to make that happen.
 *
 * You will have access to the $routes object within that file without
 * needing to reload it.
 */
if (file_exists(APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php')) {
	require APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php';
}
