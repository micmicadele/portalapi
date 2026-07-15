<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SkeletalApprover extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = "tSkeletalApprover";
    protected $fillable = [
        "brcode",
        "Approver",
        "Trdate",
        "Branch",
        "HeadId",
        "ApprLevel"
    ];
    public $timestamps = false;
}
