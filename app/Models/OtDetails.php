<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OtDetails extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'totdetails';
}
