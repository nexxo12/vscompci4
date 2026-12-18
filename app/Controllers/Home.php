<?php

namespace App\Controllers;

use App\Models\Masterbarang;
use App\Models\Supplier;

class Home extends BaseController
{
	protected Masterbarang $masterbarang;
	protected Supplier $supplier;
	public function __construct()
	{
		$this->masterbarang = new Masterbarang();
		$this->supplier = new Supplier();
	}
	public function index()
	{
		if (strtolower(trim((string) session()->get('LEVEL'))) === 'kasir') {
			$nowWib = new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta'));
			$hour = (int) $nowWib->format('G');
			$greeting = $hour >= 4 && $hour < 11
				? 'Selamat Pagi'
				: ($hour < 15 && $hour >= 11
					? 'Selamat Siang'
					: ($hour < 19 && $hour >= 15 ? 'Selamat Sore' : 'Selamat Malam'));

			return view('index', [
				'tittle' => 'Dashboard - VSKomputer',
				'dashboardIsKasir' => true,
				'dashboardGreeting' => $greeting,
				'dashboardDate' => $nowWib->format('d-m-Y'),
				'dashboardName' => (string) session()->get('NAMA_LOGIN'),
			]);
		}

		$db = \Config\Database::connect();
		$today = date('Y-m-d');
		$monthStart = date('Y-m-01');
		$previousMonthStart = date('Y-m-01', strtotime('-1 month', strtotime($monthStart)));
		$comparisonDay = min((int) date('j'), (int) date('t', strtotime($previousMonthStart)));
		$previousMonthEnd = substr($previousMonthStart, 0, 7) . '-' . str_pad((string) $comparisonDay, 2, '0', STR_PAD_LEFT);

		$periodTotals = [];
		$periodRanges = [
			'current' => [$monthStart, $today],
			'previous' => [$previousMonthStart, $previousMonthEnd],
		];
		foreach ($periodRanges as $period => [$startDate, $endDate]) {
			$salesTotals = $db->table('penjualan')
				->select('COALESCE(SUM(total_harga), 0) AS total_penjualan, COALESCE(SUM(laba), 0) AS total_laba', false)
				->where('TANGGAL_TRANSAKSI >=', $startDate)
				->where('TANGGAL_TRANSAKSI <=', $endDate)
				->get()
				->getRowArray();
			$purchaseTotals = $db->table('pembelian_barang')
				->select('COALESCE(SUM(COALESCE(HARGA_BELI, 0) * COALESCE(JUMLAH, 0)), 0) AS total_pembelian', false)
				->where('TGL_BELI >=', $startDate)
				->where('TGL_BELI <=', $endDate)
				->get()
				->getRowArray();
			$invoiceTotals = $db->table('inv_penjualan')
				->select('COALESCE(SUM(potongan), 0) AS total_potongan, COALESCE(SUM(laba_bersih), 0) AS total_laba_bersih', false)
				->where('TGL_TRX >=', $startDate)
				->where('TGL_TRX <=', $endDate)
				->get()
				->getRowArray();

			$periodTotals[$period] = [
				'total_sales' => (float) ($salesTotals['total_penjualan'] ?? 0),
				'gross_profit' => (float) ($salesTotals['total_laba'] ?? 0),
				'purchase_total' => (float) ($purchaseTotals['total_pembelian'] ?? 0),
				'admin_deduction' => (float) ($invoiceTotals['total_potongan'] ?? 0),
				'net_profit' => (float) ($invoiceTotals['total_laba_bersih'] ?? 0),
			];
		}

		$buildTrend = static function (float $current, float $previous, bool $higherIsBetter = true): array {
			$direction = $current <=> $previous;
			$isFavorable = $higherIsBetter ? $direction > 0 : $direction < 0;

			if ($previous == 0.0) {
				$label = $current == 0.0 ? '0,00%' : 'Baru';
			} else {
				$percentage = (($current - $previous) / abs($previous)) * 100;
				$sign = $percentage > 0 ? '+' : '';
				$label = $sign . number_format($percentage, 2, ',', '.') . '%';
			}

			return [
				'label' => $label,
				'icon' => $direction > 0 ? 'mdi-arrow-up' : ($direction < 0 ? 'mdi-arrow-down' : 'mdi-arrow-right'),
				'class' => $direction === 0 ? 'text-muted' : ($isFavorable ? 'text-success' : 'text-danger'),
			];
		};

		$dashboardMetricTrends = [];
		foreach ([
			'total_sales' => true,
			'gross_profit' => true,
			'purchase_total' => false,
			'admin_deduction' => false,
			'net_profit' => true,
		] as $metric => $higherIsBetter) {
			$dashboardMetricTrends[$metric] = $buildTrend(
				$periodTotals['current'][$metric],
				$periodTotals['previous'][$metric],
				$higherIsBetter
			);
		}

		$dashboardOrderCount = $db->table('inv_penjualan')
			->where('TGL_TRX >=', $monthStart)
			->where('TGL_TRX <=', $today)
			->countAllResults();

		$dailySales = $db->table('inv_penjualan')
			->select('TGL_TRX, SUM(COALESCE(GRAND_TOTAL, 0)) AS omzet, SUM(COALESCE(laba_bersih, 0)) AS laba_bersih', false)
			->where('TGL_TRX >=', $monthStart)
			->where('TGL_TRX <=', $today)
			->groupBy('TGL_TRX')
			->orderBy('TGL_TRX', 'ASC')
			->get()
			->getResultArray();

		$salesByDate = [];
		foreach ($dailySales as $dailySale) {
			$salesByDate[$dailySale['TGL_TRX']] = $dailySale;
		}

		$trendLabels = [];
		$trendRevenue = [];
		$trendProfit = [];
		for ($day = 1; $day <= (int) date('j'); $day++) {
			$date = sprintf('%s-%02d', date('Y-m'), $day);
			$trendLabels[] = date('d M', strtotime($date));
			$trendRevenue[] = (float) ($salesByDate[$date]['omzet'] ?? 0);
			$trendProfit[] = (float) ($salesByDate[$date]['laba_bersih'] ?? 0);
		}

		$currentYear = (int) date('Y');
		$yearlyProfitRows = $db->table('inv_penjualan')
			->select('MONTH(TGL_TRX) AS bulan, SUM(COALESCE(laba_bersih, 0)) AS laba_bersih', false)
			->where('TGL_TRX >=', $currentYear . '-01-01')
			->where('TGL_TRX <', ($currentYear + 1) . '-01-01')
			->groupBy('MONTH(TGL_TRX)', false)
			->orderBy('bulan', 'ASC')
			->get()
			->getResultArray();

		$yearlyProfitByMonth = [];
		foreach ($yearlyProfitRows as $profitRow) {
			$yearlyProfitByMonth[(int) $profitRow['bulan']] = (float) $profitRow['laba_bersih'];
		}

		$monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
		$yearlyProfitValues = [];
		for ($month = 1; $month <= 12; $month++) {
			$yearlyProfitValues[] = $yearlyProfitByMonth[$month] ?? 0;
		}

		$channelSales = $db->table('inv_penjualan')
			->select('BARANG, SUM(COALESCE(GRAND_TOTAL, 0)) AS omzet', false)
			->whereIn('BARANG', ['Tokopedia', 'Shopee', 'CASH'])
			->where('TGL_TRX >=', $monthStart)
			->where('TGL_TRX <=', $today)
			->groupBy('BARANG')
			->get()
			->getResultArray();

		$channelRevenue = ['Tokopedia' => 0, 'Shopee' => 0, 'CASH' => 0];
		foreach ($channelSales as $channelSale) {
			$channel = strtolower(trim((string) $channelSale['BARANG']));
			if ($channel === 'tokopedia') {
				$channelRevenue['Tokopedia'] += (float) $channelSale['omzet'];
			} elseif ($channel === 'shopee') {
				$channelRevenue['Shopee'] += (float) $channelSale['omzet'];
			} elseif ($channel === 'cash') {
				$channelRevenue['CASH'] += (float) $channelSale['omzet'];
			}
		}

		$lowStockItems = $db->table('master_barang')
			->select('ID_BARANG, NAMA_BARANG, STOK, SATUAN')
			->where('STOK', 1)
			->orderBy('STOK', 'ASC')
			->orderBy('NAMA_BARANG', 'ASC')
			->get()
			->getResultArray();

		$topSellingItems = $db->table('penjualan')
			->select('master_barang.NAMA_BARANG, SUM(COALESCE(penjualan.JUMLAH_BELI, 0)) AS jumlah_terjual', false)
			->join('master_barang', 'master_barang.ID_BARANG = penjualan.ID_BARANG')
			->where('penjualan.TANGGAL_TRANSAKSI >=', $monthStart)
			->where('penjualan.TANGGAL_TRANSAKSI <=', $today)
			->groupBy('penjualan.ID_BARANG, master_barang.NAMA_BARANG')
			->orderBy('jumlah_terjual', 'DESC')
			->orderBy('master_barang.NAMA_BARANG', 'ASC')
			->limit(5)
			->get()
			->getResultArray();

		$cashBalance = $db->table('buku_kas')
			->select('COALESCE(SUM(COALESCE(PEMASUKAN_KAS, 0)) - SUM(COALESCE(PENGELUARAN_KAS, 0)), 0) AS saldo_kas', false)
			->get()
			->getRowArray();

		$cashMonthlyRevenue = $db->table('inv_penjualan')
			->select('COALESCE(SUM(GRAND_TOTAL), 0) AS omzet', false)
			->where('BARANG', 'CASH')
			->where('TGL_TRX >=', $monthStart)
			->where('TGL_TRX <=', $today)
			->get()
			->getRowArray();
		$monthlyRevenue = (float) ($cashMonthlyRevenue['omzet'] ?? 0);

		$data = [
			'tittle' => 'Dashboard - VSKomputer',
			'dashboardMetricValues' => $periodTotals['current'],
			'dashboardMetricTrends' => $dashboardMetricTrends,
			'dashboardOrderCount' => $dashboardOrderCount,
			'totalbarang' => $this->masterbarang->countAllResults(),
			'totalsupplier' => $this->supplier->countAllResults(),
			'dashboardTrendLabels' => $trendLabels,
			'dashboardTrendRevenue' => $trendRevenue,
			'dashboardTrendProfit' => $trendProfit,
			'dashboardYearlyProfitLabels' => $monthNames,
			'dashboardYearlyProfitValues' => $yearlyProfitValues,
			'dashboardChannelRevenue' => $channelRevenue,
			'dashboardLowStockItems' => $lowStockItems,
			'dashboardTopSellingItems' => $topSellingItems,
			'dashboardCashBalance' => (float) ($cashBalance['saldo_kas'] ?? 0),
			'dashboardMonthlyRevenue' => $monthlyRevenue,
			'dashboardEstimatedTax' => $monthlyRevenue * 0.005,
		];
		return view('index', $data);
	}
}
