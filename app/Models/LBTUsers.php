<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LBTUsers extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = "tLBT_Users";
    public $timestamps = false;
}
