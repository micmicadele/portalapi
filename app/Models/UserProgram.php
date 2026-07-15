<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserProgram extends Model
{
    use HasFactory;
    protected $connection = 'portal';
    protected $table = 'user_programs';
    protected $fillable = [
        'ProgramId',
        'EmpId',
        'VisitCount'
    ];
    public $timestamps = false;
}
