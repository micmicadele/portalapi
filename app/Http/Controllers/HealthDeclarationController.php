<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\HealthDeclarationForm;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;

class HealthDeclarationController extends Controller
{
    public function show($empid)
    {
        $now = Carbon::now()->format("Y-m-d");

        return response()->json(HealthDeclarationForm::whereDate("trdate", $now)->where("Empid", $empid)->first());
    }

    public function store(Request $request)
    {
        try {
            $hd = HealthDeclarationForm::create($request->all());
            return response()->json(["message" => "Success", "status" => 201, "hdid" => $hd->uid]);
        } catch (Exception $e) {
            return response()->json(["message" => $e->getMessage(), "status" => 400]);
        }
    }

    public function print($uid)
    {
        $data = HealthDeclarationForm::selectRaw("CONCAT(Fname,' ',LEFT(Mname, 1),'. ',Lname,' ',Suffix) AS wname, uid, TrDate, tbl_ecq_hd_form.Empid, Temperature, CurrAddStreet, CurrAddBrgy, CurrAddCity, Travel, Exposed, Cough, Colds, SoreThroat, ShortnessofBreath, Diarrhea, LossofSmell, LossofTaste, Chills")
            ->join("tEmployee", "tbl_ecq_hd_form.empid", "=", "tEmployee.empid")
            ->where("tbl_ecq_hd_form.uid", $uid)
            ->first();

        return Pdf::loadView("forms.HealthDeclaration", ["data" => $data])->setPaper("letter", "portrait")->stream("hr_hd_print.php");
    }
}
