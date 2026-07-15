<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IDScheduling extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = "tid_scheduling";
    protected $fillable = [
        "Empid",
        "trdate_start",
        "trdate_end",
        "timeid",
        "modifierid",
        "datemodified",
        "effectdate",
        "status",
        "approverid"
    ];
    public $timestamps = false;
}
