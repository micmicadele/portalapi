<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Leave extends Model
{
    use HasFactory;

    protected $connection = 'pis';
    protected $table = 'hr_tbl_leavehist';

    public $timestamps = false;
}
