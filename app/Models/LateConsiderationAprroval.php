<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LateConsiderationAprroval extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = "tLBT_4ApprLateArrivalConsideration";
    protected $primaryKey = "UniqueID";
    protected $fillable = [
        "ApproverID",
        "EmpId",
        "RecordNo",
        "cStatus",
        "ApprLevel",
        "DateForwarded"
    ];
    public $timestamps = false;
}
