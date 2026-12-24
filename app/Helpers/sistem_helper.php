<?php

if (!function_exists('log_aktivitas')) {
    function log_aktivitas(string $modul, string $aksi, ?string $refId, string $deskripsi, $dataLama = null, $dataBaru = null): void
    {
        try {
            $redact = static function ($data) use (&$redact) {
                if (is_object($data)) {
                    $data = get_object_vars($data);
                }
                if (!is_array($data)) {
                    return $data;
                }

                foreach ($data as $key => $value) {
                    if (strtoupper((string) $key) === 'PASSWORD') {
                        unset($data[$key]);
                    } else {
                        $data[$key] = $redact($value);
                    }
                }

                return $data;
            };
            $encode = static function ($data) use ($redact): ?string {
                if ($data === null) {
                    return null;
                }

                $json = json_encode($redact($data), JSON_UNESCAPED_UNICODE);
                if ($json === false) {
                    try {
                        log_message('error', 'Gagal mengubah data activity_log ke JSON: ' . json_last_error_msg());
                    } catch (\Throwable $ignored) {
                    }
                    return null;
                }

                return $json;
            };
            $request = service('request');
            $session = session();
            $activityLog = new \App\Models\ActivityLog();
            $inserted = $activityLog->insert([
                'WAKTU_LOG' => date('Y-m-d H:i:s'),
                'ID_LOGIN' => is_scalar($session->get('ID_LOGIN')) ? $session->get('ID_LOGIN') : null,
                'USERNAME' => is_scalar($session->get('USERNAME')) ? (string) $session->get('USERNAME') : null,
                'LEVEL' => is_scalar($session->get('LEVEL')) ? strtolower(trim((string) $session->get('LEVEL'))) : null,
                'MODUL' => $modul,
                'AKSI' => strtoupper($aksi),
                'REF_ID' => $refId,
                'DESKRIPSI' => $deskripsi,
                'DATA_LAMA' => $encode($dataLama),
                'DATA_BARU' => $encode($dataBaru),
                'IP_ADDRESS' => $request ? $request->getIPAddress() : null,
            ]);
            if (!$inserted) {
                throw new \RuntimeException('Insert activity_log mengembalikan false.');
            }
        } catch (\Throwable $e) {
            try {
                log_message('error', 'Gagal menyimpan activity_log: ' . $e->getMessage());
            } catch (\Throwable $ignored) {
            }
        }
    }
}

if (!function_exists('is_periode_locked')) {
    function is_periode_locked(?string $tanggal): bool
    {
        try {
            if ($tanggal === null || trim($tanggal) === '') {
                return false;
            }

            $tanggal = trim($tanggal);
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
            $errors = \DateTimeImmutable::getLastErrors();
            if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
                $date = \DateTimeImmutable::createFromFormat('!d/m/Y', $tanggal);
                $errors = \DateTimeImmutable::getLastErrors();
            }
            if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
                return false;
            }

            $period = $date->format('Y-m-01');
            $row = (new \App\Models\ClosingPeriode())
                ->builder()
                ->select('STATUS_LOCK')
                ->where('PERIODE', $period)
                ->get()
                ->getRowArray();

            return strtoupper(trim((string) ($row['STATUS_LOCK'] ?? ''))) === 'LOCKED';
        } catch (\Throwable $e) {
            try {
                log_message('error', 'Gagal memeriksa closing_periode: ' . $e->getMessage());
            } catch (\Throwable $ignored) {
            }

            return true;
        }
    }
}

if (!function_exists('get_lock_message')) {
    function get_lock_message(string $tanggal): string
    {
        try {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', trim($tanggal));
            $errors = \DateTimeImmutable::getLastErrors();
            if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
                $date = \DateTimeImmutable::createFromFormat('!d/m/Y', trim($tanggal));
                $errors = \DateTimeImmutable::getLastErrors();
            }
            if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
                return 'Periode tidak valid sudah dikunci. Silakan buka kunci periode melalui menu Pengaturan Sistem (khusus akun super) jika perlu revisi.';
            }

            $months = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];
            $label = $months[(int) $date->format('n')] . ' ' . $date->format('Y');

            return "Periode {$label} sudah dikunci. Silakan buka kunci periode melalui menu Pengaturan Sistem (khusus akun super) jika perlu revisi.";
        } catch (\Throwable $e) {
            try {
                log_message('error', 'Gagal membuat pesan kunci periode: ' . $e->getMessage());
            } catch (\Throwable $ignored) {
            }
            return 'Periode sudah dikunci. Silakan buka kunci periode melalui menu Pengaturan Sistem (khusus akun super) jika perlu revisi.';
        }
    }
}

if (!function_exists('barang_id_match_expression')) {
    function barang_id_match_expression(string $barangAlias, string $relatedAlias): string
    {
        foreach ([$barangAlias, $relatedAlias] as $alias) {
            if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $alias)) {
                throw new \InvalidArgumentException('Alias tabel barang tidak valid.');
            }
        }

        static $idCollationsMatch = null;
        if ($idCollationsMatch === null) {
            $idColumns = \Config\Database::connect()->query(
                "SELECT COLLATION_NAME
                 FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME IN ('master_barang', 'pembelian_barang', 'stok_gudang', 'aset_inventaris')
                   AND COLUMN_NAME = 'ID_BARANG'"
            )->getResultArray();
            $collations = array_unique(array_column($idColumns, 'COLLATION_NAME'));
            $idCollationsMatch = count($idColumns) === 4
                && count($collations) === 1
                && reset($collations) !== null;
        }

        if ($idCollationsMatch) {
            return $relatedAlias . '.ID_BARANG = ' . $barangAlias . '.ID_BARANG';
        }

        return 'CONVERT(' . $relatedAlias . '.ID_BARANG USING utf8mb4) COLLATE utf8mb4_unicode_ci = ' .
            'CONVERT(' . $barangAlias . '.ID_BARANG USING utf8mb4) COLLATE utf8mb4_unicode_ci';
    }
}

if (!function_exists('barang_aset_murni_condition')) {
    function barang_aset_murni_condition(string $barangAlias = 'master_barang'): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $barangAlias)) {
            throw new \InvalidArgumentException('Alias tabel barang tidak valid.');
        }

        $matchesBarang = static function (string $alias) use ($barangAlias): string {
            return barang_id_match_expression($barangAlias, $alias);
        };
        $hasMainWarehouseTradePurchase = 'NOT EXISTS (
            SELECT 1
            FROM pembelian_barang pb_main
            LEFT JOIN supplier s_main ON s_main.ID_SUPP = pb_main.ID_SUPP
            WHERE ' . $matchesBarang('pb_main') . '
              AND pb_main.ID_GUDANG_TUJUAN = 1
              AND UPPER(TRIM(COALESCE(s_main.JENIS_SUPPLIER, \'\'))) <> \'ASET_INVENTARIS\'
        )';
        $hasNoMainWarehouseStock = 'COALESCE((
            SELECT SUM(sg_main.STOK)
            FROM stok_gudang sg_main
            WHERE ' . $matchesBarang('sg_main') . '
              AND sg_main.ID_GUDANG = 1
        ), 0) <= 0';

        return '(
            EXISTS (
                SELECT 1
                FROM kategori k_asset
                WHERE k_asset.ID_KATEGORI = ' . $barangAlias . '.ID_KATEGORI
                  AND (
                    LOWER(TRIM(COALESCE(k_asset.KATEGORI, \'\'))) LIKE \'%inventaris%\'
                    OR LOWER(TRIM(COALESCE(k_asset.KATEGORI, \'\'))) LIKE \'%aset%\'
                    OR LOWER(TRIM(COALESCE(k_asset.KATEGORI, \'\'))) LIKE \'%asset%\'
                  )
            )
            OR (
                EXISTS (
                    SELECT 1
                    FROM pembelian_barang pb_asset
                    LEFT JOIN supplier s_asset ON s_asset.ID_SUPP = pb_asset.ID_SUPP
                    WHERE ' . $matchesBarang('pb_asset') . '
                      AND (
                        pb_asset.ID_GUDANG_TUJUAN = 3
                        OR UPPER(TRIM(COALESCE(s_asset.JENIS_SUPPLIER, \'\'))) = \'ASET_INVENTARIS\'
                      )
                )
                AND ' . $hasNoMainWarehouseStock . '
                AND ' . $hasMainWarehouseTradePurchase . '
            )
            OR (
                EXISTS (
                    SELECT 1
                    FROM aset_inventaris ai_asset
                    WHERE ' . $matchesBarang('ai_asset') . '
                      AND UPPER(TRIM(ai_asset.SUMBER_ASET)) = \'PEMBELIAN\'
                      AND UPPER(TRIM(ai_asset.STATUS_ASET)) = \'AKTIF\'
                )
                AND ' . $hasNoMainWarehouseStock . '
                AND ' . $hasMainWarehouseTradePurchase . '
            )
        )';
    }
}

if (!function_exists('barang_aset_inventaris_condition')) {
    function barang_aset_inventaris_condition(string $barangAlias = 'master_barang'): string
    {
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $barangAlias)) {
            throw new \InvalidArgumentException('Alias tabel barang tidak valid.');
        }

        return '(' . barang_aset_murni_condition($barangAlias) . '
            OR EXISTS (
                SELECT 1
                FROM pembelian_barang pb_asset_any
                LEFT JOIN supplier s_asset_any ON s_asset_any.ID_SUPP = pb_asset_any.ID_SUPP
                WHERE ' . barang_id_match_expression($barangAlias, 'pb_asset_any') . '
                  AND (
                    pb_asset_any.ID_GUDANG_TUJUAN = 3
                    OR UPPER(TRIM(COALESCE(s_asset_any.JENIS_SUPPLIER, \'\'))) = \'ASET_INVENTARIS\'
                  )
            )
            OR EXISTS (
                SELECT 1
                FROM aset_inventaris ai_asset_any
                WHERE ' . barang_id_match_expression($barangAlias, 'ai_asset_any') . '
                  AND UPPER(TRIM(ai_asset_any.SUMBER_ASET)) = \'PEMBELIAN\'
                  AND UPPER(TRIM(ai_asset_any.STATUS_ASET)) = \'AKTIF\'
            )
        )';
    }
}

if (!function_exists('is_barang_aset_murni')) {
    function is_barang_aset_murni(mixed $idBarang): bool
    {
        if (!is_scalar($idBarang) || trim((string) $idBarang) === '') {
            return false;
        }

        return \Config\Database::connect()
            ->table('master_barang mb')
            ->where('mb.ID_BARANG', trim((string) $idBarang))
            ->where(barang_aset_murni_condition('mb'), null, false)
            ->countAllResults() > 0;
    }
}

if (!function_exists('is_barang_aset_inventaris')) {
    function is_barang_aset_inventaris(mixed $idBarang): bool
    {
        if (!is_scalar($idBarang) || trim((string) $idBarang) === '') {
            return false;
        }

        return \Config\Database::connect()
            ->table('master_barang mb')
            ->where('mb.ID_BARANG', trim((string) $idBarang))
            ->where(barang_aset_inventaris_condition('mb'), null, false)
            ->countAllResults() > 0;
    }
}
