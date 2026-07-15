<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Helper\TransactionHistoryCtrl;
use App\Models\Adjustment;
use App\Models\AdjustmentDetails;
use App\Models\AdjustmentRequest;
use App\Models\Employee;
use App\Models\HrApprover;
use App\Models\PayrollAdjustmentApplication;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayrollAdjustmentApplicationController extends Controller
{
    public function show($id)
    {
        return AdjustmentRequest::select('tAdjRequest.*', 'lbAdjustment.Description')->where('empid', $id)->join('lbAdjustment', 'lbAdjustment.AdjId', '=', 'tAdjRequest.adjustment')->get();
    }

    public function getPayrollDetails($empid)
    {
        return User::select('PayFreq', 'wname', 'zxBSAmt.BSAmt', 'Department', 'Division')
            ->leftJoin('zxBSAmt', 'tEmployee.EmpID', '=', 'zxBSAmt.EmpID')
            ->where('tEmployee.EmpID', $empid)
            ->first();
    }

    public function getAdjustmentsType()
    {
        return Adjustment::select('AdjID', 'Description')
            ->where([
                ['description', '!=', 'Salary Adjustment'],
                ['description', '!=', 'SL Conversion'],
                ['description', '!=', 'VL Conversion'],
                ['description', '!=', 'Other Adjustment']
            ])
            ->get();
    }

    public function checkPayrollAdjustments(Request $request)
    {
        $request->validate([
            "adjid" => "required",
            "otid" => "required",
            "empid" => "required",
            "adjdate" => "required"
        ]);

        $isExisting = Adjustment::join("tAdjRequest", "lbAdjustment.adjid", "=", "tAdjRequest.adjustment")
            ->where([
                ["empid", $request->empid],
                ["adjustment", $request->adjid],
                ["otno", $request->otid],
                ["adjdate", $request->adjdate]
            ])->get();

        if (count($isExisting) != 0)
            return response(["message" => "This data is already filled!", "status" => 201]);
    }

    public function getHrApprover($empid)
    {
        $user = Employee::where('empid', $empid)->first();
        $approver = HrApprover::select("empid")->where("division", $user->Division)->first();

        if ($approver) return $approver->empid;

        $approver = HrApprover::select("empid")->where("payfreq", $user->PayFreq)->whereNull("division")->first();
        return $approver->empid;
    }

    public function savePayrollAdjustments(Request $request)
    {
        // Date Default Format
        date_default_timezone_set("Asia/Hong_Kong");

        $request->validate([
            "payfreq" => "required",
            "adjid" => "required",
            // "otid" => "required",
            // "otdetails" => "required",
            "empid" => "required",
            "adjdate" => "required",
            "amount" => "required",
            "reason" => "required",
            "approverid" => "required",
        ]);

        try {
            DB::transaction(function () use ($request) {
                $hrid = $this->getHrApprover($request->empid);
                $today = date('d');
                $dateencode = date("Y/m/d H:i:s");
                $total = intval($request->excessreg) + intval($request->amount);
                if ($today >= '25') {
                    $curdate = date("Y-m-d");
                    $year = date("Y");
                    $month = date('F', strtotime('first day of +2 month', strtotime($curdate)));
                    $startdate = date('Y-m-d', strtotime('first day of +1 month', strtotime($curdate)));
                    $enddate = date('Y-m-d', strtotime('last day of +1 month', strtotime($curdate)));
                } else {
                    $curdate = date("Y-m-d");
                    $year = date("Y");
                    $month = date('F', strtotime('first day of +1 month', strtotime($curdate)));
                    $startdate = date('Y-m-d', strtotime('first day of +1 month', strtotime($curdate)));
                    $enddate = date('Y-m-d', strtotime('last day of +1 month', strtotime($curdate)));
                }

                AdjustmentRequest::create([
                    'empid' => $request->empid,
                    'adjustment' => $request->adjid,
                    'otno' => $request->otid == " " || $request->otid == null ? 0 : floatval($request->otid),
                    'otdetails' => $request->otdetails ?? "",
                    'startperiod' => $startdate,
                    'endperiod' => $enddate,
                    'month' => $month,
                    'year' => $year,
                    'payfreq' => $request->payfreq,
                    'adjdate' => date("Y-m-d", strtotime($request->adjdate)),
                    'amt' => $total,
                    'min' => $request->mins == " " ? 0 : floatval($request->mins),
                    'day' => $request->days == " " ? 0 : floatval($request->days),
                    'status' => 0,
                    'reason' => $request->reason,
                    'forwardto' => $request->approverid,
                    'dateencode' => $dateencode,
                ]);

                $adj = AdjustmentRequest::selectRaw("Max(adjid) as adjidMax")->first();

                AdjustmentDetails::create([
                    'AdjID' => $adj->adjidMax,
                    'EmpID' => $request->empid,
                    'Approver' => $request->approverid,
                    'Trdate' => date("Y-m-d", strtotime($request->adjdate)),
                    'ApprLevel' => 0,
                    'HrId' => $hrid
                ]);

                $history_data = (object) [
                    'program_name' => 'eSuite',
                    'action_type' => 'Filed application for Payroll Adjustment record # ' . $adj->adjidMax,
                    'UserID' => $request->empid,
                    'employee' => $request->empid
                ];

                app(TransactionHistoryCtrl::class)->record($history_data);
            });

            return response(["message" => "Record has been Inserted", "status" => 201], 201);
        } catch (Exception $e) {
            return response(["message" => "Error:" . $e, "status" => 400], 400);
        }
    }
}
