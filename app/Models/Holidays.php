<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Holidays extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = 'lbHolCal';
    protected $primaryKey = 'HCalID';
    protected $fillable =
    [
        'HCalID',
        'holcode1',
        'HolType',
        'HolRate',
        'CalDesc',
        'HMonth',
        'HDay',
        'CalDate',
        'Branch',
        'Notes',
        'UserID',
        'UserDate',
    ];

    public $timestamps = false;
}
