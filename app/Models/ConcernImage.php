<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConcernImage extends Model
{
    use HasFactory;
    protected $connection = "system";
    protected $table = "tbl_Concerns_convo_image";
    protected $fillable = [
        "uid",
        "concernid",
        "img_src",
        "img_id"
    ];
    public $timestamps = false;
}
