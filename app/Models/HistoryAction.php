<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoryAction extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tbl_history_actions';
    protected $primaryKey = 'uid';
    protected $fillable = [
        'program_name',
        'dateandtime',
        'empid',
        'action_type',
        'employee',
        'transaction'
    ];
    public $timestamps = false;
}
