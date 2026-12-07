<?php

namespace App\Models;

use CodeIgniter\Model;

class Customer extends Model
{
    protected $table      = 'pelanggan';
    protected $primaryKey = 'ID_PELANGGAN';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $allowedFields    = ['ID_PELANGGAN', 'NAMA', 'ALAMAT_CUST', 'HP'];


    public function generateIdCustomer(): string
    {
        $totalData = $this->countAllResults();
        $urutan    = $totalData + 1;
        $idBaru    = (string) $urutan;

        // Pengaman: jika sebelumnya ada data yang dihapus sehingga nomor bentrok,
        // naikkan urutan +1 sampai ditemukan ID_PELANGGAN yang belum terpakai
        while ($this->where('ID_PELANGGAN', $idBaru)->countAllResults() > 0) {
            $urutan++;
            $idBaru = (string) $urutan;
        }

        return $idBaru;
    }

    public function showcustomer()
    {
        return $this->findAll();
    }
}
