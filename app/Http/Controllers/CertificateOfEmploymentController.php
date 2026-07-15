<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\COE;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CertificateOfEmploymentController extends Controller
{
    // -- Get All COE
    public function getCoe($emp_id)
    {
        $Coe = COE::select(
            DB::raw("ROW_NUMBER() OVER (ORDER BY tcoe.id) AS 'index'"),
            'tcoe.id',
            DB::raw('RTRIM(temployee.wName) as name'),
            'tcoe.reason',
            'tcoe.type',
            'tcoe.status'
        )
            ->leftJoin("temployee", "temployee.EmpID", "=", "tcoe.empid")
            ->where("tcoe.empid", $emp_id)->get();
        return response()->json($Coe, 200);
    }

    // -- Insert COE
    public function postCOE(Request $request)
    {
        $rules = [
            "empid" => "required",
            "purpose" => 'required|string|max:255',
            "type" => 'required|max:1',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 400);
        }

        try {
            $remarks = "";
            if ($request->remarks) {
                $remarks = $request->remarks;
            }

            $insert = COE::create([
                'empId' => $request->empid,
                'reason' => $request->purpose,
                'type' => $request->type,
                'status' => 0,
                'addedBy' => $request->empid,
                'approvedBy' => $request->empid,
                'remarks' => $remarks,
            ]);

            if ($insert) {
                return response()->json(['message' => 'Success!', 'status' => 201], 201);
            } else {
                return response()->json(['message' => 'Error in insert Query!', 'status' => 400], 400);
            }
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
