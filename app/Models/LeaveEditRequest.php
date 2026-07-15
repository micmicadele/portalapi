<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveEditRequest extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = "tLBT_LeaveEditApproval";
    protected $primaryKey = "RecordNo";
    protected $fillable = [
        "empid",
        "slearned",
        "slbalance",
        "slused",
        "vlearned",
        "vlbalance",
        "vlused",
        "comments",
        "requested_by",
        "approved_by",
        "forwarded_to",
        "status"
    ];
    public $timestamps = true;
}
