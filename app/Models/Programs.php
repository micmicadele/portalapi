<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Programs extends Model
{
    use HasFactory;
    protected $connection = 'portal';
    protected $table = 'lbprograms';
    protected $fillable = [
        'ProgramName',
        'ProgramUrl',
        'Descrip',
        'Logo'
    ];
    public $timestamps = false;
}
