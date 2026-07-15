<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NonReportingEmployees extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = "tbl_non_reporting_employees";
    protected $primaryKey = "uid";
    protected $fillable = [
        "empid",
        "periodFrom",
        "periodTo",
        "remarks",
        "type",
        "last_log",
        "days_absent",
        "requested_by",
        "approved_by",
        "forwarded_to",
        "status"
    ];
    public $timestamps = true;
}
