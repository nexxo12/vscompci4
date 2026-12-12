<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddIncentiveToPayroll extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('insentif_gaji', 'gaji_karyawan')) {
            $this->forge->addColumn('gaji_karyawan', [
                'insentif_gaji' => [
                    'type' => 'DOUBLE',
                    'null' => false,
                    'default' => 0,
                    'after' => 'tunjangan_gaji',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('insentif_gaji', 'gaji_karyawan')) {
            $this->forge->dropColumn('gaji_karyawan', 'insentif_gaji');
        }
    }
}
