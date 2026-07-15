<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Recommendation extends Model
{
    use HasFactory;
    protected $connection = 'system';
    protected $table = 'tbl_Recommendation';
    protected $fillable = [
        "source_id",
        "recommendation",
        "recommended_by",
        "recommended_date"
    ];
    public $timestamps = false;
}
