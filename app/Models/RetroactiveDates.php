<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RetroactiveDates extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = "tblRetroactiveDates";
    protected $primaryKey = "id";
    protected $fillable = [
        "date_from",
        "date_to",
        "until",
        "status",
        "created_at",
        "updated_at"
    ];
    public $timestamps = true;
}
