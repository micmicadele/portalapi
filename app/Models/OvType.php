<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OvType extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'lbOvType';
    public $timestamps = false;
}
