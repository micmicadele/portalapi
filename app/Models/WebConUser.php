<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WebConUser extends Model
{
    use HasFactory;
    protected $connection = "portal";
    protected $table = "user";
    protected $primaryKey = "emp_id";
    protected $fillable = [
        "emp_id",
        "username",
        "bio",
        "image",
        "last_active"
    ];
    public $timestamps = false;

    public function isOnline()
    {
        return $this->last_active && $this->last_active_at->gt(Carbon::now()->subMinutes(1));
    }
}
