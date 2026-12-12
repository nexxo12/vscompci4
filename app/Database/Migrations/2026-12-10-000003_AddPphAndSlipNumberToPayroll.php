<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPphAndSlipNumberToPayroll extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('pph_gaji', 'gaji_karyawan')) {
            $this->forge->addColumn('gaji_karyawan', [
                'pph_gaji' => [
                    'type' => 'DOUBLE',
                    'null' => false,
                    'default' => 0,
                    'after' => 'potongan_gaji',
                ],
            ]);
        }

        if (!$this->db->fieldExists('nomor_surat', 'gaji_karyawan')) {
            $this->forge->addColumn('gaji_karyawan', [
                'nomor_surat' => [
                    'type' => 'VARCHAR',
                    'constraint' => 32,
                    'null' => true,
                    'after' => 'payment_gaji',
                ],
            ]);
        }

        if (!$this->db->tableExists('gaji_surat_nomor')) {
            $this->forge->addField([
                'nomor_urut' => [
                    'type' => 'BIGINT',
                    'unsigned' => true,
                    'auto_increment' => true,
                ],
                'id_gaji' => [
                    'type' => 'INT',
                    'constraint' => 11,
                ],
            ]);
            $this->forge->addKey('nomor_urut', true);
            $this->forge->addKey('id_gaji', false, true);
            $this->forge->createTable('gaji_surat_nomor', true);
        }

        $this->db->query('ALTER TABLE gaji_surat_nomor AUTO_INCREMENT = 27');
        $this->db->query(
            'INSERT INTO gaji_surat_nomor (id_gaji)
             SELECT g.id_gaji
             FROM gaji_karyawan g
             WHERE g.payment_gaji IS NOT NULL
               AND NOT EXISTS (
                    SELECT 1 FROM gaji_surat_nomor s WHERE s.id_gaji = g.id_gaji
               )
             ORDER BY g.id_gaji'
        );
        $this->db->query(
            "UPDATE gaji_karyawan g
             INNER JOIN gaji_surat_nomor s ON s.id_gaji = g.id_gaji
             SET g.nomor_surat = CONCAT(LPAD(s.nomor_urut, 3, '0'), '/', DATE_FORMAT(g.payment_gaji, '%m.%Y'))
             WHERE g.payment_gaji IS NOT NULL AND g.nomor_surat IS NULL"
        );
    }

    public function down()
    {
        if ($this->db->tableExists('gaji_surat_nomor')) {
            $this->forge->dropTable('gaji_surat_nomor');
        }
        if ($this->db->fieldExists('nomor_surat', 'gaji_karyawan')) {
            $this->forge->dropColumn('gaji_karyawan', 'nomor_surat');
        }
        if ($this->db->fieldExists('pph_gaji', 'gaji_karyawan')) {
            $this->forge->dropColumn('gaji_karyawan', 'pph_gaji');
        }
    }
}
