<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UtApproval extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tLBT_4ApprUt';
    public $timestamps = false;
}
