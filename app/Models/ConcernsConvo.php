<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConcernsConvo extends Model
{
    use HasFactory;
    protected $connection = 'system';
    protected $table = 'tbl_Concerns_convo';
    protected $primaryKey = 'uid';
    protected $fillable = [
        'headuid',
        'sender',
        'receiver',
        'msg',
        'msgsent',
        'msgread',
        'file_id',
        'file_attachment',
    ];
    public $timestamps = false;
}
