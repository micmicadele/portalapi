<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdvancesApplication extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tAdvances';
    protected $primaryKey = "AdvNumber";
    public $timestamps = false;
}
