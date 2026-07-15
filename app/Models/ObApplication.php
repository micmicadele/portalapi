<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ObApplication extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tLBT_ObHist';
    protected $primaryKey = "RecordNo";
    protected $fillable = [
        "DateFiled",
        "EmpId",
        "Origin",
        "Destination",
        "DepDate",
        "EstNoDays",
        "Purpose",
        "PerDiem",
        "Transpo",
        "Hotel",
        "Others",
        "ArvDate",
        "ActNoDays",
        "Uploaded",
        "Edited",
        "Approved1",
        "Approved2",
        "Approved3",
        "Approved4",
        "Approved5",
        "FinalStatus",
        "Remarks",
        "Cancelled",
        "ContactId",
        "ContactName",
        "Acknowledge",
        "Approvedby",
        "Notedby",
        "appr1date",
        "appr2date",
        "appr3date",
        "appr4date",
        "appr5date",
        "approvernote1",
        "approvernote2",
        "approvernote3",
        "approvernote4",
        "approvernote5",
        "forwardto",
        "ArvDateEdit"
    ];

    public $timestamps = false;
}
