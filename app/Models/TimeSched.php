<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimeSched extends Model
{
    use HasFactory;

    protected $connection = "pis";
    protected $table = "lbTimeSched";
    public $timestamps = false;
}
