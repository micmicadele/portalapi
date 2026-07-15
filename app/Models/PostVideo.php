<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PostVideo extends Model
{
    use HasFactory;
    protected $connection = 'portal';
    protected $table = 'post_videos';
    protected $primaryKey = "id";
    protected $fillable = [
        'post_id',
        'video',
        'inserted_at',
    ];

    public $timestamps = false;
}
