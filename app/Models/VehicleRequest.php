<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VehicleRequest extends Model
{
    use HasFactory;
    protected $connection = 'admin';
    protected $table = 'tTRdetails';
    protected $fillable =
    [
        "TRid",
        "brcode",
        "trdate",
        "destination",
        "purpose",
        "passenger",
        "traveldate",
        "reqBy",
        "receivedBy",
        "deptHead",
        "isCancelled",
        "posted",
        "department",
        "Division",
        "TOStatus",
        "tonumber",
        "driver"
    ];

    public $timestamps = false;
}
