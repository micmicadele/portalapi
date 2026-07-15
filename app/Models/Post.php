<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    use HasFactory;
    protected $connection = 'portal';
    protected $table = 'post';
    protected $primaryKey = "post_id";
    protected $fillable = [
        'caption',
        'posted_by',
        'emp_id',
    ];

    public $timestamps = true;
}
