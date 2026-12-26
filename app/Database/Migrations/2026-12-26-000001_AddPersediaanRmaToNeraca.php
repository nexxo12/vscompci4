<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPersediaanRmaToNeraca extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('persediaan_rma', 'neraca')) {
            $this->forge->addColumn('neraca', [
                'persediaan_rma' => [
                    'type' => 'DOUBLE',
                    'null' => false,
                    'default' => 0,
                    'after' => 'persediaan_barang',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('persediaan_rma', 'neraca')) {
            $this->forge->dropColumn('neraca', 'persediaan_rma');
        }
    }
}
