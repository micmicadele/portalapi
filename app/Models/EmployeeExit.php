<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EmployeeExit extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = "tEmployee_exit";
    public $timestamps = false;
}
