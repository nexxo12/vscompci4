<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class FixAssetPurchaseMasterStock extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('pembelian_barang') || !$this->db->fieldExists('ID_GUDANG_TUJUAN', 'pembelian_barang')) {
            throw new \RuntimeException('Kolom tujuan gudang pembelian belum tersedia.');
        }

        $this->db->query('DROP TRIGGER IF EXISTS `UPDATE STOK`');
        $this->db->query('DROP TRIGGER IF EXISTS `jumlah hg stok`');

        $this->db->query(
            "CREATE TRIGGER `UPDATE STOK`
             AFTER INSERT ON `pembelian_barang`
             FOR EACH ROW
             BEGIN
                 IF COALESCE(NEW.ID_GUDANG_TUJUAN, 1) = 1 THEN
                     UPDATE master_barang
                        SET STOK = STOK + NEW.JUMLAH
                      WHERE ID_BARANG = NEW.ID_BARANG;
                 END IF;
             END"
        );

        $this->db->query(
            "CREATE TRIGGER `jumlah hg stok`
             AFTER INSERT ON `pembelian_barang`
             FOR EACH ROW
             BEGIN
                 IF COALESCE(NEW.ID_GUDANG_TUJUAN, 1) = 1 THEN
                     UPDATE master_barang
                        SET G_TOTAL = STOK * NEW.HARGA_BELI
                      WHERE ID_BARANG = NEW.ID_BARANG;
                 END IF;
             END"
        );
    }

    public function down()
    {
        $this->db->query('DROP TRIGGER IF EXISTS `jumlah hg stok`');
        $this->db->query('DROP TRIGGER IF EXISTS `UPDATE STOK`');

        $this->db->query(
            "CREATE TRIGGER `UPDATE STOK`
             AFTER INSERT ON `pembelian_barang`
             FOR EACH ROW
             UPDATE master_barang
                SET STOK = STOK + NEW.JUMLAH
              WHERE ID_BARANG = NEW.ID_BARANG"
        );

        $this->db->query(
            "CREATE TRIGGER `jumlah hg stok`
             AFTER INSERT ON `pembelian_barang`
             FOR EACH ROW
             UPDATE master_barang
                SET G_TOTAL = STOK * NEW.HARGA_BELI
              WHERE ID_BARANG = NEW.ID_BARANG"
        );
    }
}
