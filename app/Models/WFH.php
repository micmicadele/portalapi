<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WFH extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tWFH';
    protected $fillable = [
        'Projcode',
        'trdate',
        'noofday',
        'referenceno'
    ];
    public $timestamps = false;
}
