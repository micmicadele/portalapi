<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HelpDeskNotification extends Model
{
    use HasFactory;
    protected $connection = "system";
    protected $table = "notifications";
    protected $fillable = [
        "empId",
        "seen",
        "message",
        "url"
    ];
    protected $primaryKey = "notifId";
    public $timestamps = false;
}
