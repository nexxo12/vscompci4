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
        return $this->select('*')->join('pembelian_barang', 'pembelian_barang.ID_BARANG = master_barang.ID_BARANG')->where('master_barang.ID_BARANG', $idbarang)->orderBy('pembelian_barang.TGL_BELI', 'ASC')->findAll();
    }

    public function showModalBarangbyStok()
    {
        return $this->selectSum('G_TOTAL')->where('STOK >', 0)->findAll();
    }

    public function showBarangbyStok()
    {
        return $this->select('*')->where('STOK >', 0)->findAll();
    }

    public function showJumlahisiTable()
    {
        return $this->countAllResults();
    }

    public function updateHargaBeliMasterFromLatestPurchase(): int
    {
        $this->db->query("
            UPDATE master_barang AS mb
            INNER JOIN (
                SELECT pb1.ID_BARANG, pb1.HARGA_BELI
                FROM pembelian_barang AS pb1
                INNER JOIN (
                    SELECT ID_BARANG,
                           MAX(CONCAT(COALESCE(TGL_BELI, '0000-00-00'), '|', LPAD(ID_BELI, 50, '0'))) AS latest_key
                    FROM pembelian_barang
                    WHERE HARGA_BELI IS NOT NULL
                      AND HARGA_BELI > 0
                    GROUP BY ID_BARANG
                ) AS latest
                    ON latest.ID_BARANG = pb1.ID_BARANG
                   AND CONCAT(COALESCE(pb1.TGL_BELI, '0000-00-00'), '|', LPAD(pb1.ID_BELI, 50, '0')) = latest.latest_key
                WHERE pb1.HARGA_BELI IS NOT NULL
                  AND pb1.HARGA_BELI > 0
            ) AS latest_price ON latest_price.ID_BARANG = mb.ID_BARANG
            SET mb.HARGA_BELI_MASTER = latest_price.HARGA_BELI,
                mb.G_TOTAL = latest_price.HARGA_BELI * COALESCE(mb.STOK, 0)
        ");

        return $this->db->affectedRows();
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
