<?php

namespace App\Models;

use CodeIgniter\Model;

class SuratJalan extends Model
{
    protected $table      = 'surat_jalan';
    protected $primaryKey = 'ID_SURAT';
    protected $allowedFields = ['SURAT_NOMOR', 'SURAT_TYPE', 'SURAT_TANGGAL', 'SURAT_KEPADA', 'SURAT_ALAMAT', 'SURAT_BARANG', 'SURAT_QTY', 'SURAT_KETERANGAN', 'SURAT_SERIAL', 'SURAT_KERUSAKAN', 'SURAT_COLY', 'SURAT_STATUS', 'SURAT_TGL_TERIMA', 'SURAT_INVOICE'];


    public function RandomNumber()
    {
        do {
            $number = mt_rand(100, 999999);
            $exists = $this->where('SURAT_NOMOR', $number)->first();
        } while ($exists !== null);

        return $number;
    }

    public function RandomNumber2()
    {
        do {
            $number = mt_rand(100, 999999);
            $exists = $this->where('SURAT_NOMOR', $number)->first();
        } while ($exists !== null);

        return $number;
    }

    public function RandomNumberPengiriman()
    {
        do {
            $number = mt_rand(100, 999999);
            $exists = $this->where('SURAT_NOMOR', 'SJ-VSC-' . $number)->first();
        } while ($exists !== null);

        return $number;
    }

    public function showSuratJalanService(mixed $nomor)
    {
        return $this->select('*')->where('ID_SURAT', $nomor)->findAll();
    }

    public function showSuratJalanServiceByNumber(mixed $nomor)
    {
        return $this->select('*')
            ->where('SURAT_NOMOR', $nomor)
            ->where('SURAT_TYPE', 'Service')
            ->findAll();
    }

    public function exportServiceProses(): array
    {
        return $this->select('SURAT_NOMOR, SURAT_TANGGAL, SURAT_KEPADA, SURAT_BARANG, SURAT_KERUSAKAN, SURAT_STATUS, SURAT_TGL_TERIMA')
            ->where('SURAT_TYPE', 'Service')
            ->where('SURAT_STATUS', 'Proses')
            ->orderBy('SURAT_TANGGAL', 'DESC')
            ->orderBy('ID_SURAT', 'DESC')
            ->findAll();
    }

    public function printSuratJalanService(mixed $nomor)
    {
        return $this->select('*')->where('SURAT_NOMOR', $nomor)->findAll();
    }

    public function printSuratJalanPengiriman(mixed $nomor)
    {
        return $this->where('SURAT_NOMOR', $nomor)
            ->where('SURAT_TYPE', 'kirim')
            ->orderBy('ID_SURAT', 'ASC')
            ->findAll();
    }

    public function deleteSuratJalanService(mixed $nomor)
    {
        return $this->where('SURAT_NOMOR', $nomor)->delete();
    }

    public function updateSuratJalanService(mixed $nomor, array $data)
    {
        return $this->where('ID_SURAT', $nomor)->set($data)->update();
    }
}
