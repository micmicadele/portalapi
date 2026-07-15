<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveDocuments extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = "tLBT_LvDocs";
    protected $fillable = [
        "EmpId",
        "LvType",
        "DocNo",
        "Receivedby",
        "Receivedpos",
        "Posted",
        "FiledOn",
        "RecordNo",
        "DateEncoded",
        "ValidUntil",
        "Remarks"
    ];
    protected $primaryKey = "uid";
    public $timestamps = false;
}
