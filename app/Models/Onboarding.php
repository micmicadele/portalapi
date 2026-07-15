<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Onboarding extends Model
{
    use HasFactory;

    protected $connection = "system";
    protected $table = "tbl_onboardings";
    protected $fillable = [
        "empid",
        "home",
        "application",
        "admin"
    ];

    public $timestamps = false;
}
