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
	$routes->get('/transaksi/penjualan', 'Transaksi::penjualan');
	$routes->get('/transaksi/proforma', 'Transaksi::proforma');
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

$routes->get('/karyawan', 'Finance::index');
$routes->get('/karyawan/pengaturan', 'Finance::setting');
$routes->get('/karyawan/gaji', 'Finance::gaji');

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
