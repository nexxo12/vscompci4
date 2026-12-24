<?php

namespace App\Models;

use CodeIgniter\Model;

class ClosingPeriode extends Model
{
    protected $table = 'closing_periode';
    protected $primaryKey = 'ID_CLOSING';
    protected $returnType = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps = false;
    protected $allowedFields = [
        'PERIODE',
        'STATUS_LOCK',
        'CATATAN',
        'LOCKED_BY',
        'LOCKED_AT',
        'UNLOCKED_BY',
        'UNLOCKED_AT',
    ];
}
