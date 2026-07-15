<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveApproval extends Model
{
    use HasFactory;

    protected $connection = 'pis';
    protected $table = 'tLBT_4ApprLv';
    public $timestamps = false;
}
