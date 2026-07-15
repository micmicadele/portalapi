<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OblApproval extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = "tLBT_4ApprOb";
    protected $primaryKey = "UniqueID";
    protected $fillable = [
        "ApproverID",
        "EmpId",
        "RecordNo",
        "cStatus",
        "ApprLevel",
        "ForLunch",
        "DateForwarded"
    ];
    public $timestamps = false;
}
