<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class COE extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tCoe';
    protected $fillable = [
        'empId',
        'reason',
        'type',
        'status',
        'addedBy',
        'approvedBy',
        'remarks',
    ];
    public $timestamps = false;
}
