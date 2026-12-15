<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWarehouseInventory extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('master_gudang')) {
            $this->forge->addField([
                'ID_GUDANG' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'unsigned' => false,
                    'auto_increment' => true,
                ],
                'KODE_GUDANG' => [
                    'type' => 'VARCHAR',
                    'constraint' => 20,
                ],
                'NAMA_GUDANG' => [
                    'type' => 'VARCHAR',
                    'constraint' => 100,
                ],
                'JENIS_GUDANG' => [
                    'type' => 'ENUM',
                    'constraint' => ['UTAMA', 'RETUR'],
                ],
                'KETERANGAN' => [
                    'type' => 'VARCHAR',
                    'constraint' => 255,
                    'null' => true,
                ],
                'STATUS_AKTIF' => [
                    'type' => 'TINYINT',
                    'constraint' => 1,
                    'default' => 1,
                ],
            ]);
            $this->forge->addKey('ID_GUDANG', true);
            $this->forge->addUniqueKey('KODE_GUDANG');
            $this->forge->createTable('master_gudang', true);
        }

        if (!$this->db->tableExists('stok_gudang')) {
            $this->forge->addField([
                'ID_STOK_GUDANG' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'auto_increment' => true,
                ],
                'ID_BARANG' => [
                    'type' => 'VARCHAR',
                    'constraint' => 50,
                ],
                'ID_GUDANG' => [
                    'type' => 'INT',
                    'constraint' => 11,
                ],
                'STOK' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'default' => 0,
                ],
            ]);
            $this->forge->addKey('ID_STOK_GUDANG', true);
            $this->forge->addUniqueKey(['ID_BARANG', 'ID_GUDANG']);
            $this->forge->addKey('ID_GUDANG');
            $this->forge->createTable('stok_gudang', true);
        }

        if (!$this->db->tableExists('mutasi_gudang')) {
            $this->forge->addField([
                'ID_MUTASI' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'auto_increment' => true,
                ],
                'NO_MUTASI' => [
                    'type' => 'VARCHAR',
                    'constraint' => 50,
                ],
                'TANGGAL_MUTASI' => [
                    'type' => 'DATE',
                ],
                'ID_BARANG' => [
                    'type' => 'VARCHAR',
                    'constraint' => 50,
                ],
                'DARI_GUDANG' => [
                    'type' => 'INT',
                    'constraint' => 11,
                ],
                'KE_GUDANG' => [
                    'type' => 'INT',
                    'constraint' => 11,
                ],
                'QTY' => [
                    'type' => 'INT',
                    'constraint' => 11,
                ],
                'REF_TRANSAKSI' => [
                    'type' => 'VARCHAR',
                    'constraint' => 100,
                    'null' => true,
                ],
                'KETERANGAN' => [
                    'type' => 'VARCHAR',
                    'constraint' => 255,
                    'null' => true,
                ],
                'ID_LOGIN' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('ID_MUTASI', true);
            $this->forge->addUniqueKey('NO_MUTASI');
            $this->forge->addKey('TANGGAL_MUTASI');
            $this->forge->addKey('ID_BARANG');
            $this->forge->createTable('mutasi_gudang', true);
        }

        $this->db->query(
            "INSERT INTO master_gudang (ID_GUDANG, KODE_GUDANG, NAMA_GUDANG, JENIS_GUDANG, KETERANGAN, STATUS_AKTIF)
             VALUES (1, 'GD-UTAMA', 'Gudang Utama', 'UTAMA', 'Stok siap jual', 1)
             ON DUPLICATE KEY UPDATE KODE_GUDANG = VALUES(KODE_GUDANG)"
        );
        $this->db->query(
            "INSERT INTO master_gudang (ID_GUDANG, KODE_GUDANG, NAMA_GUDANG, JENIS_GUDANG, KETERANGAN, STATUS_AKTIF)
             VALUES (2, 'GD-RETUR', 'Gudang Retur', 'RETUR', 'Stok karantina dan RMA', 1)
             ON DUPLICATE KEY UPDATE KODE_GUDANG = VALUES(KODE_GUDANG)"
        );
        $this->db->query(
            'INSERT INTO stok_gudang (ID_BARANG, ID_GUDANG, STOK)
             SELECT ID_BARANG, 1, COALESCE(STOK, 0) FROM master_barang WHERE 1 = 1
             ON DUPLICATE KEY UPDATE STOK = VALUES(STOK)'
        );
    }

    public function down()
    {
        if ($this->db->tableExists('mutasi_gudang')) {
            $this->forge->dropTable('mutasi_gudang', true);
        }
        if ($this->db->tableExists('stok_gudang')) {
            $this->forge->dropTable('stok_gudang', true);
        }
        if ($this->db->tableExists('master_gudang')) {
            $this->forge->dropTable('master_gudang', true);
        }
    }
}
