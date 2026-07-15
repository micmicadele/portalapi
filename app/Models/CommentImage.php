<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommentImage extends Model
{
    use HasFactory;
    protected $connection = 'portal';
    protected $table = 'comment_images';
    protected $primaryKey = "id";
    protected $fillable = [
        'comment_id',
        'image',
        'inserted_at',
    ];

    public $timestamps = false;
}
