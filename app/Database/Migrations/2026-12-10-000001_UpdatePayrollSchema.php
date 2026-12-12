<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdatePayrollSchema extends Migration
{
    public function up()
    {
        if (!$this->db->fieldExists('gaji_pokok', 'gaji_karyawan')) {
            $this->forge->addColumn('gaji_karyawan', [
                'gaji_pokok' => [
                    'type' => 'DOUBLE',
                    'null' => false,
                    'default' => 0,
                    'after' => 'periode_gaji',
                ],
            ]);
        }

        if (!$this->db->fieldExists('keterangan_gaji', 'gaji_karyawan')) {
            $this->forge->addColumn('gaji_karyawan', [
                'keterangan_gaji' => [
                    'type' => 'VARCHAR',
                    'constraint' => 255,
                    'null' => true,
                    'after' => 'total_gaji',
                ],
            ]);
        }

        $this->db->query(
            'ALTER TABLE gaji_karyawan
             MODIFY tunjangan_gaji DOUBLE NOT NULL DEFAULT 0,
             MODIFY potongan_gaji DOUBLE NOT NULL DEFAULT 0,
             MODIFY total_gaji DOUBLE NOT NULL DEFAULT 0'
        );

        $this->dropUniqueIndexesFor(['id_karyawan']);
        if (!$this->hasUniqueIndex(['id_karyawan', 'periode_gaji'])) {
            $this->db->query(
                'ALTER TABLE gaji_karyawan
                 ADD UNIQUE KEY uq_gaji_karyawan_periode (id_karyawan, periode_gaji)'
            );
        }
    }

    public function down()
    {
        $this->dropUniqueIndexesFor(['id_karyawan', 'periode_gaji']);
        if (!$this->hasUniqueIndex(['id_karyawan'])) {
            $this->db->query('ALTER TABLE gaji_karyawan ADD UNIQUE KEY id_karyawan_gaji (id_karyawan)');
        }
        $this->db->query('ALTER TABLE gaji_karyawan MODIFY periode_gaji DATE NULL');

        if ($this->db->fieldExists('keterangan_gaji', 'gaji_karyawan')) {
            $this->forge->dropColumn('gaji_karyawan', 'keterangan_gaji');
        }
        if ($this->db->fieldExists('gaji_pokok', 'gaji_karyawan')) {
            $this->forge->dropColumn('gaji_karyawan', 'gaji_pokok');
        }
    }

    private function hasUniqueIndex(array $columns): bool
    {
        foreach ($this->db->getIndexData('gaji_karyawan') as $index) {
            if ($index->type === 'UNIQUE' && $index->fields === $columns) {
                return true;
            }
        }

        return false;
    }

    private function dropUniqueIndexesFor(array $columns): void
    {
        foreach ($this->db->getIndexData('gaji_karyawan') as $index) {
            if ($index->type === 'UNIQUE' && $index->fields === $columns) {
                $this->db->query(
                    'ALTER TABLE gaji_karyawan DROP INDEX ' . $this->db->escapeIdentifiers($index->name)
                );
            }
        }
    }
}
