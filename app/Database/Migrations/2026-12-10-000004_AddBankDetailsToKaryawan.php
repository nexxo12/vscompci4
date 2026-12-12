<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBankDetailsToKaryawan extends Migration
{
    public function up()
    {
        $columns = [];

        if (!$this->db->fieldExists('bank_rekening_karyawan', 'karyawan')) {
            $columns['bank_rekening_karyawan'] = [
                'type' => 'VARCHAR',
                'constraint' => 100,
                'null' => true,
            ];
        }
        if (!$this->db->fieldExists('nomor_rekening_karyawan', 'karyawan')) {
            $columns['nomor_rekening_karyawan'] = [
                'type' => 'VARCHAR',
                'constraint' => 50,
                'null' => true,
            ];
        }
        if (!$this->db->fieldExists('nama_rekening_karyawan', 'karyawan')) {
            $columns['nama_rekening_karyawan'] = [
                'type' => 'VARCHAR',
                'constraint' => 150,
                'null' => true,
            ];
        }

        if ($columns !== []) {
            $this->forge->addColumn('karyawan', $columns);
        }
    }

    public function down()
    {
        foreach (['bank_rekening_karyawan', 'nomor_rekening_karyawan', 'nama_rekening_karyawan'] as $column) {
            if ($this->db->fieldExists($column, 'karyawan')) {
                $this->forge->dropColumn('karyawan', $column);
            }
        }
    }
}
