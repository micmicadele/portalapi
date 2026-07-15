<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HrApprover extends Model
{
    use HasFactory;

    protected $connection = 'pis';
    protected $table = 'lbHrApprover';
    public $timestamps = false;
}
