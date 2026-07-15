<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LateArrivalConsideration extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = "tLBT_LateArrivalConsideration";
    protected $primaryKey = 'RecordNo';
    protected $fillable = [
        "EmpId",
        "trdate",
        "DateFiled",
        "reason",
        "Approved1",
        "Approved2",
        "Approved3",
        "Approved4",
        "FinalStatus",
        "Remarks",
        "Cancelled",
        "forwardto",
        "is_deleted",
        "appr1date",
        "appr2date",
        "appr3date",
        "appr4date",
        "appr5date",
        "Approved5"
    ];
    public $timestamps = false;
}
