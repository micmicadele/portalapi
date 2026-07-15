<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CrdApplication extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tLBT_CdrHist';
    protected $primaryKey = "RecordNo";
    protected $fillable = [
        "DateFiled",
        "EmpId",
        "Date1",
        "Date2",
        "TimeId1",
        "TimeId2",
        "Reason",
        "Approved1",
        "Approved2",
        "Approved3",
        "Approved4",
        "Approved5",
        "FinalStatus",
        "Uploaded",
        "Remarks",
        "Cancelled",
        "approvernote1",
        "approvernote2",
        "approvernote3",
        "approvernote4",
        "approvernote5",
        "appr1date",
        "appr2date",
        "appr3date",
        "appr4date",
        "appr5date",
        "forwardto",
        "numdays",
        "is_deleted"
    ];

    public $timestamps = false;
}
