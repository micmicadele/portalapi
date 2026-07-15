<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    use HasFactory;
    protected $connection = 'portal';
    protected $table = 'comment';
    protected $primaryKey = "id";
    protected $fillable = [
        'post_id',
        'comment',
        'commented_by',
        'emp_id',
    ];

    public $timestamps = true;
}
