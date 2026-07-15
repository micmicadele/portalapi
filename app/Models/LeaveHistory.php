<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveHistory extends Model
{

    use HasFactory;

    protected $connection = 'pis';
    protected $table = 'hr_tbl_leavehist_hist';

    public $timestamps = false;
}
