<?php

namespace App\Models;

use CodeIgniter\Model;

class Supplier extends Model
{
    protected $table      = 'supplier';
    protected $primaryKey       = 'ID_SUPP';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $allowedFields = ['ID_SUPP', 'NAMA', 'ALAMAT', 'NO_HP', 'JENIS_SUPPLIER'];


    public function ShowSupplier()
    {
        return $this->select('*')->findAll();
    }

    public function generateIdSupplier(): int
    {
        $tahun     = date('Y');
        $totalData = $this->countAllResults();
        $urutan    = $totalData + 1;
        $idBaru    = (int) ($tahun . $urutan);

        // Pengaman: jika sebelumnya ada data yang dihapus sehingga nomor bentrok,
        // naikkan urutan +1 sampai ditemukan ID_SUPP yang belum terpakai
        while ($this->where('ID_SUPP', $idBaru)->countAllResults() > 0) {
            $urutan++;
            $idBaru = (int) ($tahun . $urutan);
        }

        return $idBaru;
    }
}
