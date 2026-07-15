<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Quote extends Model
{
    use HasFactory;

    protected $connection = 'pis';
    protected $table = 'lbquotes';
    protected $primaryKey = "uid";
    protected $fillable = [
        'qtext',
        'qauthor',
        'tagged',
        'datetagged',
        'month'
    ];

    public $timestamps = false;
}
