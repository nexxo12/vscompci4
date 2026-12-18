<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSalesStockLedgerTriggers extends Migration
{
    public function up()
    {
        if (
            !$this->db->tableExists('penjualan')
            || !$this->db->tableExists('master_barang')
            || !$this->db->tableExists('stok_gudang')
            || !$this->db->tableExists('kartu_stok')
        ) {
            throw new \RuntimeException('Tabel penjualan, stok_gudang, atau kartu_stok belum tersedia.');
        }

        $existingTriggers = $this->db->query(
            "SELECT TRIGGER_NAME, EVENT_MANIPULATION
             FROM information_schema.TRIGGERS
             WHERE TRIGGER_SCHEMA = DATABASE()
               AND EVENT_OBJECT_TABLE = 'penjualan'"
        )->getResultArray();
        $insertTriggerExists = false;
        $deleteTriggerExists = false;
        foreach ($existingTriggers as $trigger) {
            if (strcasecmp($trigger['TRIGGER_NAME'], 'PENJUALAN') === 0 && $trigger['EVENT_MANIPULATION'] === 'INSERT') {
                $insertTriggerExists = true;
            }
            if (strcasecmp($trigger['TRIGGER_NAME'], 'Return STOK') === 0 && $trigger['EVENT_MANIPULATION'] === 'DELETE') {
                $deleteTriggerExists = true;
            }
        }
        if (!$insertTriggerExists || !$deleteTriggerExists) {
            throw new \RuntimeException(
                'Trigger PENJUALAN dan Return STOK harus tersedia agar pencatatan kartu stok tidak mengubah alur stok.'
            );
        }

        $this->db->query('DROP TRIGGER IF EXISTS `kartu_stok_penjualan_insert`');
        $this->db->query('DROP TRIGGER IF EXISTS `kartu_stok_penjualan_delete`');

        $this->db->query(
            "CREATE TRIGGER `kartu_stok_penjualan_insert`
             AFTER INSERT ON `penjualan`
             FOR EACH ROW FOLLOWS `PENJUALAN`
             BEGIN
                 DECLARE stock_after INT DEFAULT 0;
                 DECLARE unit_cost DOUBLE DEFAULT 0;

                 SELECT COALESCE(STOK, 0), COALESCE(HARGA_BELI_MASTER, 0)
                   INTO stock_after, unit_cost
                   FROM master_barang
                  WHERE ID_BARANG = NEW.ID_BARANG;

                 INSERT INTO stok_gudang (ID_BARANG, ID_GUDANG, STOK)
                 VALUES (NEW.ID_BARANG, 1, stock_after)
                 ON DUPLICATE KEY UPDATE STOK = VALUES(STOK);

                 INSERT INTO kartu_stok
                     (ID_BARANG, ID_GUDANG, JENIS_MUTASI, REF_NO, STOK_AWAL, QTY_MASUK,
                      QTY_KELUAR, STOK_AKHIR, HARGA_MODAL, KETERANGAN, ID_LOGIN)
                 VALUES
                     (NEW.ID_BARANG, 1, 'PENJUALAN', NEW.INV_PENJUALAN,
                      stock_after + NEW.JUMLAH_BELI, 0, NEW.JUMLAH_BELI, stock_after,
                      unit_cost, 'Penjualan barang', NEW.ID_LOGIN);
             END"
        );

        $this->db->query(
            "CREATE TRIGGER `kartu_stok_penjualan_delete`
             AFTER DELETE ON `penjualan`
             FOR EACH ROW FOLLOWS `Return STOK`
             BEGIN
                 DECLARE stock_after INT DEFAULT 0;
                 DECLARE unit_cost DOUBLE DEFAULT 0;

                 SELECT COALESCE(STOK, 0), COALESCE(HARGA_BELI_MASTER, 0)
                   INTO stock_after, unit_cost
                   FROM master_barang
                  WHERE ID_BARANG = OLD.ID_BARANG;

                 INSERT INTO stok_gudang (ID_BARANG, ID_GUDANG, STOK)
                 VALUES (OLD.ID_BARANG, 1, stock_after)
                 ON DUPLICATE KEY UPDATE STOK = VALUES(STOK);

                 INSERT INTO kartu_stok
                     (ID_BARANG, ID_GUDANG, JENIS_MUTASI, REF_NO, STOK_AWAL, QTY_MASUK,
                      QTY_KELUAR, STOK_AKHIR, HARGA_MODAL, KETERANGAN, ID_LOGIN)
                 VALUES
                     (OLD.ID_BARANG, 1, 'HAPUS_CART', OLD.INV_PENJUALAN,
                      stock_after - OLD.JUMLAH_BELI, OLD.JUMLAH_BELI, 0, stock_after,
                      unit_cost, 'Penjualan dibatalkan atau dihapus', OLD.ID_LOGIN);
             END"
        );
    }

    public function down()
    {
        $this->db->query('DROP TRIGGER IF EXISTS `kartu_stok_penjualan_delete`');
        $this->db->query('DROP TRIGGER IF EXISTS `kartu_stok_penjualan_insert`');
    }
}
