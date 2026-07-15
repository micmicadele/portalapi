<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LoansApplication extends Model
{
    use HasFactory;
    protected $connection = 'pis';
    protected $table = 'tLoan';
    protected $primaryKey = "LoanID";
    public $timestamps = false;
}
