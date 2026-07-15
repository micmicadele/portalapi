<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WfhApproval extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tLBT_4ApprWfh';
    public $timestamps = false;
}
