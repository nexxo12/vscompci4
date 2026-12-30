<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Filters\CSRF;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\Honeypot;

class Filters extends BaseConfig
{
	/**
	 * Configures aliases for Filter classes to
	 * make reading things nicer and simpler.
	 *
	 * @var array
	 */
	public $aliases = [
		'csrf'     => CSRF::class,
		'toolbar'  => DebugToolbar::class,
		'honeypot' => Honeypot::class,
		'auth'     => \App\Filters\AuthFilter::class,
		'super'    => \App\Filters\SuperFilter::class,
	];

	/**
	 * List of filter aliases that are always
	 * applied before and after every request.
	 *
	 * @var array
	 */
	public $globals = [
		'before' => [
			// 'honeypot',
			// 'csrf' => ['except' => [
			// 	// Tambahkan URI AJAX lama di sini jika muncul 403, contoh:
			// 	'/Transaksi/refreshid_Pembelian',
			// 	'/master/refreshid_masterbarang',
			// 	'/Transaksi/showlistbarang',
			// 	'/Transaksi/refreshidpj',
			// 	'/Transaksi/Subtotal',
			// 	'/Transaksi/TotalHarga',
			// 	'/Transaksi/GetDP',
			// 	'/Transaksi/GetDiskon',
			// 	'/Transaksi/GetNamaCustomer',
			// 	'/Transaksi/GetCatatan',
			// 	'/Transaksi/GetSumModal',
			// 	'Auth/login',
			// ]],
		],
		'after'  => [
			'toolbar',
			// 'honeypot',
		],
	];

	/**
	 * List of filter aliases that works on a
	 * particular HTTP method (GET, POST, etc.).
	 *
	 * Example:
	 * 'post' => ['csrf', 'throttle']
	 *
	 * @var array
	 */
	public $methods = [];

	/**
	 * List of filter aliases that should run on any
	 * before or after URI patterns.
	 *
	 * Example:
	 * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
	 *
	 * @var array
	 */
	public $filters = [
		'csrf' => [
			'before' => [
				'katalog-website/*',
				'katalogwebsite/*',
				'KatalogWebsite/*',
			],
		],
		'super' => [
			'before' => [
				'finance/*',
				'finance',
				'Finance/*',
				'Finance',
				'karyawan',
				'karyawan/*',
				'Karyawan',
				'Karyawan/*',
				'neraca',
				'neraca/*',
				'Neraca',
				'Neraca/*',
				'laporan/*',
				'Laporan/*',
				'user/setting',
				'user/create',
				'user/update',
				'user/delete',
				'katalog-website',
				'katalog-website/*',
				'katalogwebsite',
				'katalogwebsite/*',
				'KatalogWebsite',
				'KatalogWebsite/*',
			],
		],
	];
}
