<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Celebration extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tbl_Celebration';
    protected $primaryKey = "EmpID";

    protected $fillable = [
        'msg_type',
        'msg',
        'msg_to',
        'msg_from',
        'date_posted',
        'seen'
    ];

    public $timestamps = false;
}
