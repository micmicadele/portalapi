<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OblApplication extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tLBT_ObLunch';
    protected $primaryKey = "uid";
    protected $fillable = [
        "RecordNo",
        "EmpID",
        "OBDate",
        "DateFiled",
        "Purpose",
        "Approved1",
        "Approved2",
        "Approved3",
        "Approved4",
        "FinalStatus",
        "Remarks",
        "Cancelled",
        "forwardto"
    ];

    public $timestamps = false;
}
