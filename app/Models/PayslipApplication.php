<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayslipApplication extends Model
{
    use HasFactory;

    protected $connection = 'pis';
    protected $table = 'tPaySlip';
}
