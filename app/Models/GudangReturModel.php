<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

class GudangReturModel extends Model
{
    protected $table = 'stok_gudang';

    public function stokRetur(): BaseBuilder
    {
        return $this->db->table('stok_gudang sg')
            ->join('master_barang mb', barang_id_match_expression('mb', 'sg'), 'inner', false)
            ->where('sg.ID_GUDANG', 2)
            ->where('sg.STOK !=', 0);
    }

    public function ringkasan(): array
    {
        return $this->stokRetur()
            ->select('COUNT(CASE WHEN sg.STOK > 0 THEN 1 END) AS TOTAL_SKU', false)
            ->select('COALESCE(SUM(sg.STOK), 0) AS TOTAL_UNIT', false)
            ->select('COALESCE(SUM(sg.STOK * COALESCE(mb.HARGA_BELI_MASTER, 0)), 0) AS TOTAL_VALUASI', false)
            ->get()
            ->getRowArray();
    }
}
