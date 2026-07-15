<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DateAdjustment extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = "lbdateAdj";
    protected $fillable = [
        "empid",
        "dateModified",
        "remarks",
        "posted",
        "trdate"
    ];
    public $timestamps = false;
}
