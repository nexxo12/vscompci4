<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddOvertimeToPayroll extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('lembur_gaji', 'gaji_karyawan')) {
            $this->forge->addColumn('gaji_karyawan', [
                'lembur_gaji' => [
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
        if ($this->db->fieldExists('lembur_gaji', 'gaji_karyawan')) {
            $this->forge->dropColumn('gaji_karyawan', 'lembur_gaji');
        }
    }
}
