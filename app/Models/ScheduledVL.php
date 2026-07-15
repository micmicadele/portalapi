<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScheduledVL extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tScheduledVL';
    public $timestamps = false;
}
