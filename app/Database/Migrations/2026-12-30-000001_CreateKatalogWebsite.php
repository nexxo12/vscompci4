<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateKatalogWebsite extends Migration
{
    public function up()
    {
        $column = $this->db->query(
            'SELECT CHARACTER_SET_NAME, COLLATION_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$this->db->prefixTable('master_barang'), 'ID_BARANG']
        )->getRowArray();
        if (!$column || !preg_match('/^[a-zA-Z0-9_]+$/D', (string) $column['CHARACTER_SET_NAME'])
            || !preg_match('/^[a-zA-Z0-9_]+$/D', (string) $column['COLLATION_NAME'])) {
            throw new \RuntimeException('Kolasi master_barang.ID_BARANG tidak dapat ditentukan.');
        }
        $tableOptions = ['CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci', 'ENGINE' => 'InnoDB'];

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'nama' => ['type' => 'VARCHAR', 'constraint' => 80],
            'aktif' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('nama');
        $this->forge->createTable('katalog_kategori', false, $tableOptions);

        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'id_barang' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'id_kategori' => ['type' => 'INT', 'unsigned' => true],
            'nama_tampil' => ['type' => 'VARCHAR', 'constraint' => 150],
            'deskripsi' => ['type' => 'TEXT'],
            'kondisi' => ['type' => 'VARCHAR', 'constraint' => 10],
            'harga_tampil' => ['type' => 'DECIMAL', 'constraint' => '15,2'],
            'ketersediaan_manual' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'foto_path' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 10, 'default' => 'draft'],
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['status', 'id_kategori']);
        $this->forge->addKey('id_barang');
        $this->forge->addForeignKey('id_kategori', 'katalog_kategori', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->createTable('katalog_produk', false, $tableOptions);
        $this->db->query(
            'ALTER TABLE ' . $this->db->escapeIdentifiers($this->db->prefixTable('katalog_produk'))
            . ' MODIFY id_barang VARCHAR(100) CHARACTER SET ' . $column['CHARACTER_SET_NAME']
            . ' COLLATE ' . $column['COLLATION_NAME'] . ' NULL'
        );

        $this->db->table('katalog_kategori')->insertBatch([
            ['nama' => 'PC Rakitan'],
            ['nama' => 'Laptop'],
            ['nama' => 'Komponen'],
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('katalog_produk', true);
        $this->forge->dropTable('katalog_kategori', true);
    }
}
