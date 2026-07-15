<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OtStatus extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tLBT_OtStatus';
    protected $fillable = [
        'EmpId',
        'RecordNo',
        'Remarks'
    ];
    public $timestamps = false;
}
