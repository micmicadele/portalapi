<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OverTime extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tOvertime';
    protected $fillable = [
        'EmpId',
        'FylDate',
        'OvDate',
        'tFrom',
        'tTo',
        'OvPurpose',
        'OvStatus',
        'HROStatus',
        'Done',
        'trdate',
        'referenceno'
    ];
    public $timestamps = false;
}
