<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubmitDocuments extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = "tLBT_SubmitDocs";
    protected $fillable = [
        "LvType",
        "DocNo",
        "Remarks"
    ];
    public $timestamps = false;
}
