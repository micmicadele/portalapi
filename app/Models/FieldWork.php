<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FieldWork extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tFldWork';
    protected $fillable = [
        "EmpId",
        "OrigLoc",
        "DestLoc",
        "dFrom",
        "bDepTime",
        "EstNumDays",
        "Description",
        "FileDate",
        "HROStatus",
        "ActNumDaysDuty",
        "ActNumDaysAll",
        "dDepDate",
        "dDepTime",
        "dArvDate",
        "dArvTime",
        "ConPer",
        "Done",
        "ExecArvDate",
        "ReferenceNo"
    ];
    public $timestamps = false;
}
