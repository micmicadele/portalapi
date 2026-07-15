<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DtrBranch extends Model
{
    use HasFactory;

    protected $connection = "pis";
    protected $table = "tDtrBranch";
    protected $fillable = [
        'empid',
        'in1',
        'out1',
        'in2',
        'out2',
        'trdate',
        'late',
        'ut',
        'otcode',
        'ot',
        'nd',
        'absent',
        'sl',
        'el',
        'vl',
        'bl',
        'pl',
        'ml',
        'sus',
        'ob',
        'wfh',
        'timeid',
        'hol',
        'pmonth',
        'pyear',
        'uniqueid',
        'Remarks',
        'Excused',
        'in1brcode',
        'out1brcode',
        'in2brcode',
        'out2brcode',
        'modified',
        'Notes',
        'total_ot_hrs',
        'holcode',
        'holhours',
        'wsus',
        'slw',
        'posted',
    ];
    public $timestamps = false;
}
