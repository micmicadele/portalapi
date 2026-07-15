<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScheduledLeave extends Model
{
    use HasFactory;

    protected $connection = "pis";
    protected $table = "tScheduledLeave";
    protected $fillable = [
        "id",
        "empID",
        "leaveFrom",
        "leaveTo",
        "totalLeave",
        "nyear",
        "modifiedBy",
        "modifiedAt",
        "isRescheduled",
        "reschedReference",
    ];

    public $timestamps = false;
}
