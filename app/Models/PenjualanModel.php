<?php

namespace App\Models;

use CodeIgniter\Model;

class PenjualanModel extends Model
{
    protected $table      = 'penjualan';
    protected $primaryKey = 'ID_PENJUALAN';
    protected $allowedFields = [
        'ID_PENJUALAN',
        'INV_PENJUALAN',
        'ID_BARANG',
        'ID_PELANGGAN',
        'ID_LOGIN',
        'TANGGAL_TRANSAKSI',
        'JUMLAH_BELI',
        'HARGA_AWAL',
        'HARGA_JL',
        'DP',
        'DISKON',
        'SUBTOTAL',
        'TOTAL_HARGA',
        'TOTAL_NETT',
        'LABA',
    ];

    public function AutonumIDPJ()
    {
        return $this->selectMAX('ID_PENJUALAN')->findAll();
        // $id = $this->selectMAX('ID_PENJUALAN')->findAll();
        // foreach ($id as $key) {
        //     $id_n = $key['ID_PENJUALAN'] + 1;
        // }
        // return $id_n;
    }

    public function GetListNota(mixed $invoice)
    {
        return $this->table('penjualan')->select('*')
            ->join('master_barang', 'master_barang.ID_BARANG = penjualan.ID_BARANG')
            ->join('pelanggan', 'pelanggan.ID_PELANGGAN = penjualan.ID_PELANGGAN')
            ->join('login', 'login.ID_LOGIN = penjualan.ID_LOGIN', 'left')
            ->where('INV_PENJUALAN', $invoice)->findAll();
    }

    public function listInvoiceSuratJalan()
    {
        return $this->table('penjualan')
            ->select('penjualan.INV_PENJUALAN', false)
            ->select('MAX(penjualan.TANGGAL_TRANSAKSI) AS INVOICE_DATE', false)
            ->select("GROUP_CONCAT(master_barang.NAMA_BARANG ORDER BY penjualan.ID_PENJUALAN SEPARATOR ', ') AS BARANG", false)
            ->select('COUNT(penjualan.ID_PENJUALAN) AS JUMLAH_ITEM', false)
            ->join('master_barang', 'master_barang.ID_BARANG = penjualan.ID_BARANG')
            ->where('penjualan.INV_PENJUALAN !=', '')
            ->groupBy('penjualan.INV_PENJUALAN')
            ->orderBy('INVOICE_DATE', 'DESC');
    }

    public function itemsInvoiceSuratJalan(mixed $invoice)
    {
        return $this->table('penjualan')
            ->select(
                'penjualan.ID_PENJUALAN, penjualan.INV_PENJUALAN, penjualan.TANGGAL_TRANSAKSI, ' .
                'penjualan.JUMLAH_BELI, master_barang.ID_BARANG, master_barang.NAMA_BARANG'
            )
            ->join('master_barang', 'master_barang.ID_BARANG = penjualan.ID_BARANG')
            ->where('penjualan.INV_PENJUALAN', $invoice)
            ->orderBy('penjualan.ID_PENJUALAN', 'ASC')
            ->findAll();
    }

    public function itemInvoiceSuratJalan(mixed $invoice, mixed $saleId)
    {
        return $this->table('penjualan')
            ->select(
                'penjualan.ID_PENJUALAN, penjualan.INV_PENJUALAN, penjualan.JUMLAH_BELI, ' .
                'master_barang.ID_BARANG, master_barang.NAMA_BARANG'
            )
            ->join('master_barang', 'master_barang.ID_BARANG = penjualan.ID_BARANG')
            ->where('penjualan.INV_PENJUALAN', $invoice)
            ->where('penjualan.ID_PENJUALAN', $saleId)
            ->first();
    }

    public function JumlahQTY(mixed $invoice)
    {
        return $this->table('penjualan')->selectSum('JUMLAH_BELI')
            ->where('INV_PENJUALAN', $invoice)->findAll();
    }

    public function JumlahSubtotal(mixed $invoice)
    {
        return $this->table('penjualan')->selectSum('SUBTOTAL')
            ->where('INV_PENJUALAN', $invoice)->findAll();
    }

    public function JumlahHargaAwal(mixed $invoice)
    {
        return $this->table('penjualan')->selectSum('HARGA_AWAL')
            ->where('INV_PENJUALAN', $invoice)->findAll();
    }

    public function JumlahHargaAwalbyDate()
    {
        return $this->table('penjualan')->selectSum('HARGA_AWAL')
            ->where('month(TANGGAL_TRANSAKSI)', date('m'))->where('year(TANGGAL_TRANSAKSI)', date('Y'))->findAll();
    }

    public function JumlahHargaJual(mixed $invoice)
    {
        return $this->table('penjualan')->selectSum('HARGA_JL')
            ->where('INV_PENJUALAN', $invoice)->findAll();
    }

    public function JumlahPenjualanbyDate()
    {
        return $this->table('penjualan')->selectSum('HARGA_JL')
            ->where('month(TANGGAL_TRANSAKSI)', date('m'))->where('year(TANGGAL_TRANSAKSI)', date('Y'))->findAll();
    }

    public function JumlahLaba(mixed $invoice)
    {
        return $this->table('penjualan')->selectSum('LABA')
            ->where('INV_PENJUALAN', $invoice)->findAll();
    }

    public function JumlahLababyDate()
    {
        return $this->table('penjualan')->selectSum('LABA')
            ->where('month(TANGGAL_TRANSAKSI)', date('m'))->where('year(TANGGAL_TRANSAKSI)', date('Y'))->findAll();
    }

    public function JumlahTotalHarga(mixed $invoice)
    {
        return $this->table('penjualan')->selectSum('TOTAL_HARGA')
            ->where('INV_PENJUALAN', $invoice)->findAll();
    }

    public function JumlahDP(mixed $invoice)
    {
        return $this->table('penjualan')->selectSum('DP')
            ->where('INV_PENJUALAN', $invoice)->findAll();
    }

    public function JumlahDiskon(mixed $invoice)
    {
        return $this->table('penjualan')->selectSum('DISKON')
            ->where('INV_PENJUALAN', $invoice)->findAll();
    }
    public function JumlahNett(mixed $invoice)
    {
        return $this->table('penjualan')->selectSum('TOTAL_NETT')
            ->where('INV_PENJUALAN', $invoice)->findAll();
    }

    public function deletelist(mixed $id)
    {
        return $this->where('ID_PENJUALAN', $id)->delete();
    }
}
