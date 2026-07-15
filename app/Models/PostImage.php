<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PostImage extends Model
{
    use HasFactory;
    protected $connection = 'portal';
    protected $table = 'post_images';
    protected $primaryKey = "id";
    protected $fillable = [
        'post_id',
        'image',
        'inserted_at',
    ];

    public $timestamps = false;
}
