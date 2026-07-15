<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PermanentRD extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = "tPermanent_rd";
    protected $fillable = [
        "Empid",
        "timeid",
        "status",
        "approverid",
        "remarks",
        "requestedby",
        "brcode"
    ];
    public $timestamps = false;
}
