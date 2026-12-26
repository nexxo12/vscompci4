<?php

namespace App\Models;

use CodeIgniter\Model;

class Masterbarang extends Model
{
    protected $table      = 'master_barang';
    protected $primaryKey = 'ID_BARANG';
    protected $allowedFields = ['ID_BARANG', 'ID_KATEGORI', 'NAMA_BARANG', 'STOK', 'SATUAN', 'HARGA_BELI_MASTER', 'HARGA_JUAL', 'G_TOTAL'];

    public function MasterBarangID()
    {
        return $this->selectCount('ID_BARANG')->findAll();
    }

    public function ShowBarang()
    {
        return $this->select('*')->orderBy('NAMA_BARANG', 'ASC')->findAll();
    }

    // public function showCariBarang()
    // {
    //     return $this->select('ID_BARANG, NAMA_BARANG, STOK, HARGA_BELI')->findAll();
    // }

    public function showCariBarang()
    {
        return $this->select('*')->findAll();
    }

    public function showbarangbyid(mixed $idbarang)
    {
        return $this->select('*')->where('ID_BARANG', $idbarang)->findAll();
    }

    public function showModalBarangbyStok()
    {
        return $this->select('COALESCE(SUM(COALESCE(STOK, 0) * COALESCE(HARGA_BELI_MASTER, 0)), 0) AS G_TOTAL', false)
            ->where('STOK >', 0)
            ->where('NOT ' . barang_aset_murni_condition('master_barang'), null, false)
            ->findAll();
    }

    public function showBarangbyStok()
    {
        return $this->select('*')
            ->where('STOK >', 0)
            ->where('NOT ' . barang_aset_murni_condition('master_barang'), null, false)
            ->findAll();
    }

    public function showJumlahisiTable()
    {
        return $this->where('NOT ' . barang_aset_murni_condition('master_barang'), null, false)->countAllResults();
    }

    // public function showbarangbyid($idbarang)
    // {
    //     return $this->select('master_barang.ID_BARANG, master_barang.STOK, MAX(pembelian_barang.HARGA_BELI) as HARGA_BELI')
    //         ->join('pembelian_barang', 'pembelian_barang.ID_BARANG = master_barang.ID_BARANG')
    //         ->where('master_barang.ID_BARANG', $idbarang)
    //         ->groupBy('master_barang.ID_BARANG')
    //         ->findAll();
    // }
}
