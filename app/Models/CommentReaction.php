<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommentReaction extends Model
{
    use HasFactory;

    protected $connection = 'portal';
    protected $table = 'comment_reactions';
    protected $primaryKey = "id";
    protected $fillable = [
        'comment_id',
        'reaction',
        'reacted_by',
        'emp_id',
    ];

    public $timestamps = true;
}
