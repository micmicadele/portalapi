<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HealthDeclarationForm extends Model
{
    use HasFactory;
    protected $connection = "pis";
    protected $table = "tbl_ecq_hd_form";
    protected $primaryKey = 'uid';
    protected $fillable = [
        "TrDate",
        "Empid",
        "Temperature",
        "CurrAddStreet",
        "CurrAddBrgy",
        "CurrAddCity",
        "Travel",
        "Exposed",
        "Cough",
        "Colds",
        "SoreThroat",
        "ShortnessofBreath",
        "Diarrhea",
        "LossofSmell",
        "LossofTaste",
        "Chills",
        "ConfirmedCorrect"
    ];
    public $timestamps = false;
}
