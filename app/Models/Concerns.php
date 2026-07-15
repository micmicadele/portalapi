<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Concerns extends Model
{
    use HasFactory;
    protected $connection = 'system';
    protected $table = 'tbl_Concerns';
    protected $primaryKey = 'uid';
    protected $fillable = [
        'particulars',
        'file_id',
        'file_uploaded',
        'encoded_by',
        'encoded_date',
        'rate',
        'seen_by',
        'forward_by',
        'forward_to',
        'evaluated_by',
        'evaluated_date',
        'posted'
    ];
    public $timestamps = false;
}
