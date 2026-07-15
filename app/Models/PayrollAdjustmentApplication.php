<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PayrollAdjustmentApplication extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tAdjRequest';
    protected $primaryKey = "adjid";
    public $timestamps = false;
}
