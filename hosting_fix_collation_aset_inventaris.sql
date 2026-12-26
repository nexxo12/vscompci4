-- Samakan collation aset_inventaris dengan master_barang/pembelian_barang/stok_gudang di hosting
-- (utf8mb4_uca1400_ai_ci) agar query Cari Barang bisa memakai index tanpa CONVERT().
-- Jalankan di phpMyAdmin hosting setelah memilih database u555409251_vscompci4. Aman dijalankan ulang.

ALTER TABLE `aset_inventaris`
    CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_uca1400_ai_ci;

-- Verifikasi: semua baris harus berisi utf8mb4_uca1400_ai_ci
SELECT TABLE_NAME, COLLATION_NAME
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND COLUMN_NAME = 'ID_BARANG'
  AND TABLE_NAME IN ('master_barang','pembelian_barang','stok_gudang','aset_inventaris');
