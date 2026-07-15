<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoryTracker extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tbl_history_actions';
    protected $fillable =
    [
        'empid',
        'employee',
        'program_name',
        'action_type',
        'dateandtime',
    ];
    public $timestamps = false;
}
