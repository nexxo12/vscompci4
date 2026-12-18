<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateStockLedgerAndOpname extends Migration
{
    public function up()
    {
        if (!$this->db->tableExists('kartu_stok')) {
            $this->db->query(
                "CREATE TABLE `kartu_stok` (
                    `ID_KARTU` BIGINT(20) NOT NULL AUTO_INCREMENT,
                    `TANGGAL` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `ID_BARANG` VARCHAR(50) NOT NULL,
                    `ID_GUDANG` INT(11) NOT NULL DEFAULT 1 COMMENT '1=Gudang Utama, 2=Gudang Retur',
                    `JENIS_MUTASI` ENUM('SALDO_AWAL','PEMBELIAN','PENJUALAN','HAPUS_CART','MUTASI_MASUK','MUTASI_KELUAR','RETUR_CUST','KLAIM_SUPP','OPNAME_PLUS','OPNAME_MINUS','KOREKSI') NOT NULL,
                    `REF_NO` VARCHAR(100) DEFAULT NULL COMMENT 'No Invoice / ID Beli / No Mutasi / No Opname',
                    `STOK_AWAL` INT(11) NOT NULL DEFAULT 0,
                    `QTY_MASUK` INT(11) NOT NULL DEFAULT 0,
                    `QTY_KELUAR` INT(11) NOT NULL DEFAULT 0,
                    `STOK_AKHIR` INT(11) NOT NULL DEFAULT 0,
                    `HARGA_MODAL` DOUBLE NOT NULL DEFAULT 0,
                    `KETERANGAN` VARCHAR(255) DEFAULT NULL,
                    `ID_LOGIN` INT(11) DEFAULT NULL,
                    PRIMARY KEY (`ID_KARTU`),
                    KEY `idx_ks_barang_gudang_tgl` (`ID_BARANG`, `ID_GUDANG`, `TANGGAL`),
                    KEY `idx_ks_ref` (`REF_NO`),
                    KEY `idx_ks_jenis` (`JENIS_MUTASI`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }

        if (!$this->db->tableExists('stock_opname')) {
            $this->db->query(
                "CREATE TABLE `stock_opname` (
                    `ID_OPNAME` INT(11) NOT NULL AUTO_INCREMENT,
                    `NO_OPNAME` VARCHAR(50) NOT NULL,
                    `TANGGAL_OPNAME` DATE NOT NULL,
                    `ID_GUDANG` INT(11) NOT NULL DEFAULT 1,
                    `STATUS_OPNAME` ENUM('DRAFT','APPROVED','REJECTED') NOT NULL DEFAULT 'DRAFT',
                    `TOTAL_ITEM` INT(11) NOT NULL DEFAULT 0,
                    `TOTAL_SELISIH_QTY` INT(11) NOT NULL DEFAULT 0,
                    `TOTAL_SELISIH_NILAI` DOUBLE NOT NULL DEFAULT 0,
                    `CATATAN` VARCHAR(255) DEFAULT NULL,
                    `CREATED_BY` INT(11) DEFAULT NULL,
                    `CREATED_AT` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    `APPROVED_BY` INT(11) DEFAULT NULL,
                    `APPROVED_AT` DATETIME DEFAULT NULL,
                    PRIMARY KEY (`ID_OPNAME`),
                    UNIQUE KEY `unique_no_opname` (`NO_OPNAME`),
                    KEY `idx_so_tgl` (`TANGGAL_OPNAME`),
                    KEY `idx_so_status` (`STATUS_OPNAME`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }

        if (!$this->db->tableExists('stock_opname_detail')) {
            $this->db->query(
                "CREATE TABLE `stock_opname_detail` (
                    `ID_OPNAME_DETAIL` INT(11) NOT NULL AUTO_INCREMENT,
                    `ID_OPNAME` INT(11) NOT NULL,
                    `ID_BARANG` VARCHAR(50) NOT NULL,
                    `STOK_SISTEM` INT(11) NOT NULL DEFAULT 0,
                    `STOK_FISIK` INT(11) NOT NULL DEFAULT 0,
                    `SELISIH` INT(11) NOT NULL DEFAULT 0 COMMENT 'STOK_FISIK - STOK_SISTEM',
                    `HARGA_MODAL` DOUBLE NOT NULL DEFAULT 0,
                    `NILAI_SELISIH` DOUBLE NOT NULL DEFAULT 0 COMMENT 'SELISIH * HARGA_MODAL',
                    `ALASAN` VARCHAR(255) DEFAULT NULL,
                    PRIMARY KEY (`ID_OPNAME_DETAIL`),
                    UNIQUE KEY `unique_opname_barang` (`ID_OPNAME`, `ID_BARANG`),
                    KEY `idx_sod_barang` (`ID_BARANG`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }

        $this->db->query(
            "INSERT INTO kartu_stok
                (TANGGAL, ID_BARANG, ID_GUDANG, JENIS_MUTASI, REF_NO, STOK_AWAL, QTY_MASUK,
                 QTY_KELUAR, STOK_AKHIR, HARGA_MODAL, KETERANGAN)
             SELECT NOW(), sg.ID_BARANG, sg.ID_GUDANG, 'SALDO_AWAL',
                    CONCAT('INIT-', DATE_FORMAT(NOW(), '%Y%m')), 0, sg.STOK, 0, sg.STOK,
                    COALESCE(mb.HARGA_BELI_MASTER, 0), 'Saldo awal implementasi Kartu Stok'
             FROM stok_gudang sg
             LEFT JOIN master_barang mb ON mb.ID_BARANG = sg.ID_BARANG
             WHERE NOT EXISTS (
                 SELECT 1 FROM kartu_stok ks
                 WHERE ks.ID_BARANG = sg.ID_BARANG
                   AND ks.ID_GUDANG = sg.ID_GUDANG
                   AND ks.JENIS_MUTASI = 'SALDO_AWAL'
             )"
        );
    }

    public function down()
    {
        $this->forge->dropTable('stock_opname_detail', true);
        $this->forge->dropTable('stock_opname', true);
        $this->forge->dropTable('kartu_stok', true);
    }
}
