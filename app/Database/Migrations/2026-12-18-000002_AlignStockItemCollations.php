<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AlignStockItemCollations extends Migration
{
    public function up()
    {
        foreach (['kartu_stok', 'stock_opname_detail', 'stok_gudang'] as $table) {
            if ($this->db->tableExists($table) && $this->db->fieldExists('ID_BARANG', $table)) {
                $this->db->query(
                    'ALTER TABLE `' . $table . '` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
                );
            }
        }
    }

    public function down()
    {
        foreach (['kartu_stok', 'stock_opname_detail', 'stok_gudang'] as $table) {
            if ($this->db->tableExists($table) && $this->db->fieldExists('ID_BARANG', $table)) {
                $this->db->query(
                    'ALTER TABLE `' . $table . '` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci'
                );
            }
        }
    }
}
