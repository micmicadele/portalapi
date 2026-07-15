<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Documents extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = "tLBT_Docs";
    protected $fillable = [
        "DocNo",
        "DocName",
        "Remarks"
    ];
    public $timestamps = false;
}
