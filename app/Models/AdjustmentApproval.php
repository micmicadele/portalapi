<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AdjustmentApproval extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tAdjApproval';
    protected $fillable = [
        "ApproverID",
        "EmpId",
        "RecordNo",
        "cStatus",
        "ApprLevel"
    ];
    public $timestamps = false;
}
