<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSuratInvoiceToSuratJalan extends Migration
{
    public function up()
    {
        $this->forge->addColumn('surat_jalan', [
            'SURAT_INVOICE' => [
                'type' => 'VARCHAR',
                'constraint' => 100,
                'null' => true
            ]
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('surat_jalan', 'SURAT_INVOICE');
    }
}
