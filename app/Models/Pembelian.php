<?php

namespace App\Models;

use CodeIgniter\Model;

class Pembelian extends Model
{
    protected $table      = 'pembelian_barang';
    protected $primaryKey = 'ID_BELI';
    protected $useAutoIncrement = false;
    protected $allowedFields = [
        'ID_BELI',
        'ID_SUPP',
        'ID_GUDANG_TUJUAN',
        'ID_BARANG',
        'ID_LOGIN',
        'JUMLAH',
        'NamaSUPP',
        'SATUAN',
        'HARGA_BELI',
        'TGL_GARANSI',
        'TGL_BELI',
        'BUY_PAYMENT',
        'BUY_TGL_TEMPO',
        'BUY_TGL_PELUNASAN'
    ];


    public function AutoNumID()
    {
        $id = $this->selectCount('ID_BELI')->findAll();
        foreach ($id as $key) {
            $id_n = $key['ID_BELI'] + 1;
        }
        return $id_n;
    }

    public function showpembelian()
    {
        return $this->table('pembelian_barang')->select('*')
            ->join('master_barang', 'master_barang.ID_BARANG = pembelian_barang.ID_BARANG')
            ->join('supplier', 'supplier.ID_SUPP = pembelian_barang.ID_SUPP')->orderBy('ID_BELI', 'DESC')->findAll();
    }

    public function ringkasanPembayaran(?string $startDate = null, ?string $endDate = null, ?string $jenisPembelian = null): array
    {
        $today = $this->db->escape(date('Y-m-d'));
        $unpaidCondition = "LOWER(TRIM(COALESCE(BUY_PAYMENT, ''))) = 'tempo'
            AND COALESCE(BUY_TGL_PELUNASAN, '0000-00-00') IN ('', '0000-00-00')";
        $missingDueDate = "(BUY_TGL_TEMPO IS NULL OR BUY_TGL_TEMPO IN ('', '0000-00-00'))";
        $hasDueDate = "(BUY_TGL_TEMPO IS NOT NULL AND BUY_TGL_TEMPO NOT IN ('', '0000-00-00'))";
        $amount = 'COALESCE(JUMLAH, 0) * COALESCE(HARGA_BELI, 0)';

        $builder = $this->db->table('pembelian_barang')
            ->select("COALESCE(SUM(CASE WHEN {$unpaidCondition} AND {$hasDueDate} AND BUY_TGL_TEMPO < {$today} THEN {$amount} ELSE 0 END), 0) AS total_overdue", false)
            ->select("COALESCE(SUM(CASE WHEN {$unpaidCondition} AND ({$missingDueDate} OR BUY_TGL_TEMPO >= {$today}) THEN {$amount} ELSE 0 END), 0) AS total_belum_lunas", false);

        if ($startDate && $endDate) {
            $builder->where('TGL_BELI >=', $startDate)
                ->where('TGL_BELI <=', $endDate);
        }
        if ($jenisPembelian === 'dagang') {
            $builder->where('COALESCE(ID_GUDANG_TUJUAN,1)', 1);
        } elseif ($jenisPembelian === 'inventaris') {
            $builder->where('ID_GUDANG_TUJUAN', 3);
        }

        $row = $builder->get()->getRowArray();

        return [
            'total_belum_lunas' => (float) ($row['total_belum_lunas'] ?? 0),
            'total_overdue' => (float) ($row['total_overdue'] ?? 0),
        ];
    }

    public function showpembelianbyID(mixed $id)
    {
        return $this->table('pembelian_barang')->select('*')
            ->join('master_barang', 'master_barang.ID_BARANG = pembelian_barang.ID_BARANG')
            ->join('supplier', 'supplier.ID_SUPP = pembelian_barang.ID_SUPP')
            ->where('ID_BELI', $id)
            ->orderBy('ID_BELI', 'DESC')
            ->first();
    }

    public function deletebuy(mixed $id)
    {
        return $this->where('ID_BELI', $id)->delete();
    }

    public function JumlahPembelianbyDate()
    {
        return $this->table('pembelian_barang')->selectSum('HARGA_BELI')
            ->where('month(TGL_BELI)', date('m'))->where('year(TGL_BELI)', date('Y'))->findAll();
    }

    public function showbarangbyid(mixed $idbarang)
    {
        return $this->select('master_barang.ID_BARANG, master_barang.STOK, pembelian_barang.HARGA_BELI')
            ->join('master_barang', 'master_barang.ID_BARANG = pembelian_barang.ID_BARANG')
            ->where('pembelian_barang.ID_BARANG', $idbarang)
            ->orderBy('pembelian_barang.TGL_BELI', 'DESC')
            ->first();
    }
}
