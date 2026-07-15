<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OBStatus extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tLBT_ObStatus';
    protected $filable = ["EmpId", "RecordNo", "Remarks", "ForLunch"];
    public $timestamps = false;
}
