<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Notification extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = "notifications";
    protected $fillable = [
        "EmpID",
        "transaction_id",
        "transaction_type",
        "remarks",
        "status",
    ];
    public $timestamps = true;
}
