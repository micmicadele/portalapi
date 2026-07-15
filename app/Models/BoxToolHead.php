<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BoxToolHead extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = "tBoxToolHead";
    protected $fillable = [
        "evaluee",
        "evaluator",
        "year",
        "period",
        "date_posted",
        "status",
        "created_by",
    ];
    public $timestamps = true;
}
