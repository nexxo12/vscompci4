<?php

namespace App\Models;

use CodeIgniter\Model;

class GajiKaryawan extends Model
{
    protected $table = 'gaji_karyawan';
    protected $primaryKey = 'id_gaji';
    protected $returnType = 'array';
    protected $allowedFields = [
        'id_karyawan',
        'periode_gaji',
        'gaji_pokok',
        'tunjangan_gaji',
        'insentif_gaji',
        'lembur_gaji',
        'potongan_gaji',
        'pph_gaji',
        'total_gaji',
        'keterangan_gaji',
        'payment_gaji',
        'nomor_surat',
    ];

    public function getPeriodRows(string $period): array
    {
        return $this->builder()
            ->select('gaji_karyawan.*, karyawan.nama_karyawan, karyawan.nik_karyawan, jabatan.nama_jabatan, jabatan.departement_jabatan')
            ->join('karyawan', 'karyawan.id_karyawan = gaji_karyawan.id_karyawan')
            ->join('jabatan', 'jabatan.id_jabatan = karyawan.id_jabatan')
            ->where('gaji_karyawan.periode_gaji', $period)
            ->orderBy('karyawan.nama_karyawan', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getPeriodSummary(string $period): array
    {
        $summary = $this->builder()
            ->select(
                'COALESCE(SUM(total_gaji), 0) AS anggaran,
                COALESCE(SUM(CASE WHEN payment_gaji IS NOT NULL THEN total_gaji ELSE 0 END), 0) AS dibayar,
                COALESCE(SUM(CASE WHEN payment_gaji IS NULL THEN total_gaji ELSE 0 END), 0) AS belum_dibayar,
                COUNT(id_gaji) AS jumlah_karyawan',
                false
            )
            ->where('periode_gaji', $period)
            ->get()
            ->getRowArray();

        return [
            'anggaran' => (float) $summary['anggaran'],
            'dibayar' => (float) $summary['dibayar'],
            'belum_dibayar' => (float) $summary['belum_dibayar'],
            'jumlah_karyawan' => (int) $summary['jumlah_karyawan'],
        ];
    }

    public function generateForPeriod(string $period): int|false
    {
        $db = $this->db;
        $db->transBegin();
        $db->query(
            'INSERT INTO gaji_karyawan
                (id_karyawan, periode_gaji, gaji_pokok, tunjangan_gaji, insentif_gaji, lembur_gaji, potongan_gaji, pph_gaji, total_gaji, payment_gaji)
             SELECT k.id_karyawan, ?, j.gaji_jabatan, 0, 0, 0, 0, 0, j.gaji_jabatan, NULL
             FROM karyawan k
             INNER JOIN jabatan j ON j.id_jabatan = k.id_jabatan
             LEFT JOIN gaji_karyawan g
                ON g.id_karyawan = k.id_karyawan AND g.periode_gaji = ?
             WHERE g.id_gaji IS NULL',
            [$period, $period]
        );

        if ($db->transStatus() === false) {
            $db->transRollback();
            return false;
        }

        $inserted = $db->affectedRows();
        $db->transCommit();

        return $inserted;
    }
}
