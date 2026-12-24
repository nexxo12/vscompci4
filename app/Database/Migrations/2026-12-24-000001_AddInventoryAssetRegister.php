<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInventoryAssetRegister extends Migration
{
    public function up()
    {
        $db = $this->db;

        if (!$db->fieldExists('JENIS_SUPPLIER', 'supplier')) {
            $db->query("ALTER TABLE supplier ADD COLUMN JENIS_SUPPLIER ENUM('DAGANG','ASET_INVENTARIS') NOT NULL DEFAULT 'DAGANG' AFTER NO_HP");
        }
        if (!$db->fieldExists('ID_GUDANG_TUJUAN', 'pembelian_barang')) {
            $db->query("ALTER TABLE pembelian_barang ADD COLUMN ID_GUDANG_TUJUAN INT(11) NOT NULL DEFAULT 1 AFTER ID_BARANG");
        }

        $db->query("ALTER TABLE master_gudang MODIFY JENIS_GUDANG ENUM('UTAMA','RETUR','INVENTARIS') NOT NULL");
        $db->query("INSERT INTO master_gudang (ID_GUDANG,KODE_GUDANG,NAMA_GUDANG,JENIS_GUDANG,KETERANGAN,STATUS_AKTIF)
                    VALUES (3,'GD-INVENTARIS','Gudang Inventaris','INVENTARIS','Aset dan inventaris tetap PT',1)
                    ON DUPLICATE KEY UPDATE KODE_GUDANG=VALUES(KODE_GUDANG), NAMA_GUDANG=VALUES(NAMA_GUDANG),
                    JENIS_GUDANG=VALUES(JENIS_GUDANG), STATUS_AKTIF=1");

        if (!$db->tableExists('aset_inventaris')) {
            $db->query(
                "CREATE TABLE aset_inventaris (
                    ID_ASET INT(11) NOT NULL AUTO_INCREMENT,
                    KODE_ASET VARCHAR(50) NOT NULL,
                    ID_BARANG VARCHAR(100) DEFAULT NULL,
                    ID_BELI VARCHAR(50) DEFAULT NULL,
                    ID_SUPP INT(11) DEFAULT NULL,
                    ID_GUDANG INT(11) NOT NULL DEFAULT 3,
                    NAMA_ASET VARCHAR(100) NOT NULL,
                    KATEGORI_ASET VARCHAR(100) DEFAULT NULL,
                    SERIAL_NUMBER VARCHAR(100) DEFAULT NULL,
                    TGL_PEROLEHAN DATE NOT NULL,
                    HARGA_PEROLEHAN DOUBLE NOT NULL DEFAULT 0,
                    SUMBER_ASET ENUM('PEMBELIAN','MUTASI_UTAMA','SALDO_AWAL') NOT NULL,
                    MASA_MANFAAT_BULAN INT(11) NOT NULL DEFAULT 48,
                    NILAI_RESIDU DOUBLE NOT NULL DEFAULT 0,
                    LOKASI_PENEMPATAN VARCHAR(255) DEFAULT NULL,
                    PIC_PENGGUNA VARCHAR(100) DEFAULT NULL,
                    KONDISI ENUM('BAIK','RUSAK_RINGAN','RUSAK_BERAT','HILANG','DIJUAL_DIHAPUS') NOT NULL DEFAULT 'BAIK',
                    STATUS_ASET ENUM('AKTIF','DISPOSED') NOT NULL DEFAULT 'AKTIF',
                    TGL_GARANSI DATE DEFAULT NULL,
                    TGL_DISPOSE DATE DEFAULT NULL,
                    KETERANGAN VARCHAR(255) DEFAULT NULL,
                    ID_LOGIN INT(11) DEFAULT NULL,
                    CREATED_AT DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    UPDATED_AT DATETIME NULL,
                    PRIMARY KEY (ID_ASET),
                    UNIQUE KEY unique_kode_aset (KODE_ASET),
                    KEY idx_aset_barang (ID_BARANG),
                    KEY idx_aset_beli (ID_BELI),
                    KEY idx_aset_status (STATUS_ASET)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }

        $db->query("UPDATE pembelian_barang pb JOIN supplier s ON s.ID_SUPP=pb.ID_SUPP
                    SET pb.ID_GUDANG_TUJUAN=CASE
                        WHEN s.JENIS_SUPPLIER='ASET_INVENTARIS' THEN 3 ELSE 1 END
                    WHERE pb.ID_GUDANG_TUJUAN=1");
    }

    public function down()
    {
        $db = $this->db;
        if ($db->fieldExists('ID_GUDANG_TUJUAN', 'pembelian_barang')) {
            $db->query("ALTER TABLE pembelian_barang DROP COLUMN ID_GUDANG_TUJUAN");
        }
        if ($db->fieldExists('JENIS_SUPPLIER', 'supplier')) {
            $db->query("ALTER TABLE supplier DROP COLUMN JENIS_SUPPLIER");
        }
        $db->query("DELETE FROM master_gudang WHERE ID_GUDANG=3");
        $db->query("ALTER TABLE master_gudang MODIFY JENIS_GUDANG ENUM('UTAMA','RETUR') NOT NULL");
        $this->forge->dropTable('aset_inventaris', true);
    }
}
