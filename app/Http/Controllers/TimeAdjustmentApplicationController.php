<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Helper\TransactionHistoryCtrl;
use App\Models\AdjustmentApproval;
use App\Models\Branch;
use App\Models\DtrBranch;
use App\Models\Employee;
use App\Models\TimeAdjustmentApplication;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TimeAdjustmentApplicationController extends Controller
{
    public function createDate($date, $time)
    {
        if ($time != "" && $time != null && $time != "Invalid date") return date("$date $time");
        return null;
    }
    public function store(Request $request)
    {
        try {
            DB::transaction(function () use ($request) {
                $user = Employee::where("EmpID", $request->emp_id)->first();
                $approver = Employee::where("EmpID", $request->approver)->first();
                $applevel = $user->Department == "HRMD" ? 2 : 1;
                $date = Carbon::parse($request->dateToAdjust)->format("Y-m-d h:i:s");
                $today = Carbon::now();
                $year = $today->year;

                TimeAdjustmentApplication::create([
                    'empid' => $request->emp_id,
                    'in1' => $this->createDate($request->dateToAdjust, $request->in1),
                    'out1' => $this->createDate($request->dateToAdjust, $request->out1),
                    'in2' => $this->createDate($request->dateToAdjust, $request->in2),
                    'out2' => $this->createDate($request->dateToAdjust, $request->out2),
                    'edit1in' => $this->createDate($request->dateToAdjust, $request->editin1),
                    'edit1out' => $this->createDate($request->dateToAdjust, $request->editout1),
                    'edit2in' => $this->createDate($request->dateToAdjust, $request->editin2),
                    'edit2out' => $this->createDate($request->dateToAdjust, $request->editout2),
                    'trdate' => $date,
                    'reason' => $request->reason,
                    'notedby' => $approver->Wname,
                    'notedby_remarks' => '',
                    'approvedby' => '',
                    'approver_remarks' => '',
                    'requestdate' => $today,
                    'year' => $year
                ]);

                $adjustment = TimeAdjustmentApplication::orderByDesc('adjno')->first();

                AdjustmentApproval::create([
                    "ApproverID" => $request->approver,
                    "EmpId" => $request->emp_id,
                    "RecordNo" => $adjustment->adjno,
                    "cStatus" => 'PENDING',
                    "ApprLevel" => $applevel
                ]);

                $history_data = (object) [
                    'program_name' => 'eSuite',
                    'action_type' => 'Filed application for Time Adjustment record # ' . $adjustment->adjno,
                    'UserID' => $request->empid,
                    'employee' => $request->empid
                ];

                app(TransactionHistoryCtrl::class)->record($history_data);
            });
            $adjustment = TimeAdjustmentApplication::orderByDesc('adjno')->first();
            return response()->json(["message" => "Time Adjustment has been saved successfully", "adjustment" => $adjustment, "status" => 201]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(["message" => "Error: " . $e->getMessage(), "status" => 400]);
        }
    }

    public function printTimeAdjusment(Request $request)
    {
        $user = Employee::select('wname', 'Division')->where("EmpID", $request->emp_id)->first();
        $branch = Branch::select('brloc', 'braddress')->where('brloc', $user->Division)->first();
        $freq = TimeAdjustmentApplication::where('empid', $request->emp_id)->whereYear('trdate', date("Y"))->get();
        $adjustment = TimeAdjustmentApplication::where("EmpID", $request->emp_id)->orderByDesc('adjno')->first();

        return response()->json(["branch" => $branch, "adj" => $adjustment, "freq" => count($freq)]);
    }

    public function checkDtr(Request $request)
    {
        $request->validate([
            "EmpId" => "required",
            "Date" => "required"
        ]);

        $date = Carbon::parse($request->Date)->format("Y-m-d");

        if ($request->adj != "") {
            $dtr = TimeAdjustmentApplication::where("empid", $request->EmpId)->whereDate("trdate", $date)->where("adjno", $request->adj)->orderBy("trdate")->first();
        } else {
            $dtr =  DtrBranch::where("empid", $request->EmpId)->where("trdate", $date)->orderBy("trdate")->first();
        }

        if ($dtr) {
            return $dtr;
        } else {
            return response()->json(["message" => "NO TIME LOG FOUND!", "status" => 201]);
        }
    }
}
