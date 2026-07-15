<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConcernFiles extends Model
{
    use HasFactory;

    protected $connection = 'system';
    protected $table = 'concerns_files';
    protected $fillable = [
        "concern_id",
        "file_id",
        "file_path",
        "sender_id"
    ];
    public $timestamps = false;
}
