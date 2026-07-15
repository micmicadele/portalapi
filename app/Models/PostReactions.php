<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PostReactions extends Model
{
    use HasFactory;
    protected $connection = 'portal';
    protected $table = 'post_reactions';
    protected $primaryKey = "id";
    protected $fillable = [
        'posted_id',
        'reaction',
        'reacted_by',
        'emp_id',
    ];

    public $timestamps = true;
}
