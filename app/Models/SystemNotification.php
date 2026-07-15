<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SystemNotification extends Model
{
    use HasFactory;
    protected $connection = "system";
    protected $table = "notification";
    protected $fillable = [
        "empid",
        "seen",
        "message",
        "url",
    ];
    public $timestamps = false;
}
