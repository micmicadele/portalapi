<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\DtrBranch;
use App\Models\LateArrivalConsideration;
use App\Models\LateConsiderationAprroval;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LateConsiderationController extends Controller
{
    public function checkExisiting(Request $request)
    {
        $log = DtrBranch::where("trdate", $request->TrDate)->where("empid", $request->EmpId)->first();
        if (!$log) return response()->json(["message" => "No Logs found!", "status" => 401]);

        $latearrival = LateArrivalConsideration::where("trdate", $request->TrDate)
            ->where(function ($query) {
                $query->whereNull("is_deleted")
                    ->orWhere("is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("Cancelled")
                    ->orWhere("Cancelled", 0);
            })
            ->where("EmpId", $request->EmpId)
            ->first();
        if ($latearrival) return response()->json(["message" => "Existing date filed!", "status" => 401]);

        return response()->json(["message" => "Continue", "status" => 200]);
    }

    public function extractLateConsideration(Request $request)
    {
        $request->validate([
            'emp_id' => 'required',
            'startDate' => 'required',
            'endDate' => 'required',
        ]);

        return response()->json(LateArrivalConsideration::selectRaw("RecordNo, DateFiled, type = 'LATE ARRIVAL CONSIDERATION', trdate, reason, FinalStatus, Remarks")
            ->whereBetween('trdate', [$request->startDate, $request->endDate])
            ->where('EmpId', $request->emp_id)
            ->orderBy("trdate")
            ->where("is_deleted", 0)
            ->get());
    }

    public function store(Request $request)
    {
        try {
            DB::connection("pis")->transaction(function () use ($request) {
                $check = $this->checkExisiting($request)->getData();

                if ($check->status == 401) throw new Exception($check->message);

                $application = LateArrivalConsideration::create($request->all());

                LateConsiderationAprroval::create([
                    "ApproverID" => $request->forwardto,
                    "EmpId" => $request->EmpId,
                    "RecordNo" => $application->RecordNo,
                    "cStatus" => "PENDING",
                    "ApprLevel" => 1,
                    "DateForwarded" => Carbon::now()->format("m/d/Y H:i:s")
                ]);
            });

            return response()->json(["message" => "Success"], 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(["message" => $e->getMessage()], 500);
        }
    }
}
