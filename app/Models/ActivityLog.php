<?php

namespace App\Models;

use CodeIgniter\Model;

class ActivityLog extends Model
{
    protected $table = 'activity_log';
    protected $primaryKey = 'ID_LOG';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps = false;
    protected $allowedFields = [
        'WAKTU_LOG',
        'ID_LOGIN',
        'USERNAME',
        'LEVEL',
        'MODUL',
        'AKSI',
        'REF_ID',
        'DESKRIPSI',
        'DATA_LAMA',
        'DATA_BARU',
        'IP_ADDRESS',
    ];
}
