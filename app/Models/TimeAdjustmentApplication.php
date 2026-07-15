<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TimeAdjustmentApplication extends Model
{
    use HasFactory;

    protected $connection = "pis";
    protected $table = "tDtrAdj";
    protected $fillable = [
        'empid',
        'in1',
        'out1',
        'in2',
        'out2',
        'edit1in',
        'edit1out',
        'edit2in',
        'edit2out',
        'trdate',
        'reason',
        'notedby',
        'notedby_remarks',
        'approvedby',
        'approver_remarks',
        'requestdate',
        'year'
    ];
    public $timestamps = false;
}
