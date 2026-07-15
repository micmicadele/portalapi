<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HelpDeskUser extends Model
{
    use HasFactory;
    protected $connection = 'system';
    protected $table = 'lb_helpdesk_users';
    protected $fillable = ['emp_id', 'role', 'created_by', 'isAdmin'];
    public $timestamps = false;
}
