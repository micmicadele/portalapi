<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommentVideo extends Model
{
    use HasFactory;
    protected $connection = 'portal';
    protected $table = 'comment_videos';
    protected $primaryKey = "id";
    protected $fillable = [
        'comment_id',
        'video',
        'inserted_at',
    ];

    public $timestamps = false;
}
