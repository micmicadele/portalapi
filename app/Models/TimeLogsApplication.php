<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimeLogsApplication extends Model
{
    use HasFactory;
    protected $connection = 'pis';

    protected $table = "tDtrBranch";
    // protected $primaryKey = "empid";
    public $timestamps = false;
}
