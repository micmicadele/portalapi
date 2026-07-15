<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory;

    protected $connection = 'pis';
    protected $table = 'tEmployee';
    protected $primaryKey = "EmpID";
    protected $fillable = [
        'EmpID',
        'Fname',
        'Lname',
        'Mname',
        'dHired',
        'w_message'
    ];

    public $timestamps = false;
}
