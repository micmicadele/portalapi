<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WfhStatus extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tLBT_WfhStatus';
    protected $fillable = [
        "EmpId",
        "RecordNo",
        "Remarks"
    ];
    public $timestamps = false;
}
