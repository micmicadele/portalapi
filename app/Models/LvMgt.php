<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LvMgt extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tLvMgt';
    protected $fillable = [
        "EmpId",
        "LvType",
        "dFrom",
        "dTo",
        "NumDays",
        "Description",
        "FileDate",
        "LStatus",
        "DeptMgrStatus",
        "HROStatus",
        "PayType",
        "Done",
        "referenceno"
    ];
    public $timestamps = false;
}
