<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\CdrApproval;
use App\Models\CrdApplication;
use App\Models\CrdStatus;
use App\Models\DateAdjustment;
use App\Models\DtrBranch;
use App\Models\Employee;
use App\Models\FieldWork;
use App\Models\HrApprover;
use App\Models\LateArrivalConsideration;
use App\Models\LateConsiderationAprroval;
use App\Models\LBTUsers;
use App\Models\LeaveApplication;
use App\Models\LeaveApproval;
use App\Models\LeaveStatus;
use App\Models\LvMgt;
use App\Models\ObApplication;
use App\Models\OblApplication;
use App\Models\OblApproval;
use App\Models\OBStatus;
use App\Models\OtApplication;
use App\Models\OtApproval;
use App\Models\OtStatus;
use App\Models\OverTime;
use App\Models\ScheduledVL;
use App\Models\TimeAdjustmentApplication;
use App\Models\User;
use App\Models\UtApplication;
use App\Models\UtApproval;
use App\Models\UtStatus;
use App\Models\WFH;
use App\Models\WfhApplication;
use App\Models\WfhApproval;
use App\Models\WfhStatus;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApproverController extends Controller
{

    public function rules()
    {
        return [
            "records" => "required",
            "userid" => "required"
        ];
    }

    public function leaves($lv)
    {
        switch (trim(strtolower($lv))) {
            case "bl":
                return "BEREAVEMENT LEAVE";
            case "el":
                return "EMERGENCY LEAVE";
            case "fl":
                return "FORCED LEAVE";
            case "ml":
                return "MATERNITY LEAVE";
            case "pl":
                return "PATERNITY LEAVE";
            case "sl":
                return "SICK LEAVE";
            case "vl":
                return "VACATION LEAVE";
        }
    }
    public function getHrApprover($empid)
    {
        $user = User::where('empid', $empid)->first();
        return HrApprover::where("division", $user->Division)->get();
    }

    public function getNextApprover($approverid, $empid)
    {
        $user = LBTUsers::where("EmpId", $empid)->first();

        $count = 0;
        $approvers = (array) [$user?->Executive3, $user?->Executive2, $user?->Executive1, $user?->Manager, $user?->Supervisor];
        // -- Filter out zeros and nulls
        $approvers = array_values(array_filter($approvers, fn($approver) => $approver != 0 && $approver != null));

        foreach ($approvers as $approver) {
            if ($approver == $approverid) return $count == 0 ? 0 : $approvers[$count - 1];
            $count++;
        }

        // -- Default zero mag indicate na final approver siya at wala ng next
        return 0;
    }

    public function getApproverCount($empid)
    {
        $count = 0;

        $crd = CrdApplication::where("approverid", $empid)->get();
        $count += count($crd);

        $lv = LeaveApproval::where("approverid", $empid)->get();
        $count += count($lv);

        $ob = ObApplication::where("approverid", $empid)->get();
        $count += count($ob);

        $ot = OtApplication::where("approverid", $empid)->get();
        $count += count($ot);

        $ut = UtApplication::where("approverid", $empid)->get();
        $count += count($ut);

        $adj = TimeAdjustmentApplication::where("approverid", $empid)->get();
        $count += count($adj);

        return $count;
    }

    public function showNeedApproval($empid)
    {
        $crd = CdrApproval::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName)),division,positn,tLBT_CdrHist.*")
            ->join('tEmployee', 'tLBT_4ApprCdr.EmpId', '=', 'tEmployee.EmpId')
            ->join('tLBT_CdrHist', 'tLBT_4ApprCdr.RecordNo', '=', 'tLBT_CdrHist.RecordNo')
            ->where("approverid", $empid)
            ->where(function ($query) {
                $query->whereNull("tLBT_CdrHist.is_deleted")
                    ->orWhere("tLBT_CdrHist.is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("tLBT_CdrHist.Cancelled")
                    ->orWhere("tLBT_CdrHist.Cancelled", 0);
            })
            ->orderByDesc('DateFiled')
            ->get();

        $lv = LeaveApproval::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName)),division,positn,tLBT_LvHist.*")
            ->join('tEmployee', 'tLBT_4ApprLv.EmpId', '=', 'tEmployee.EmpId')
            ->join('tLBT_LvHist', 'tLBT_4ApprLv.RecordNo', '=', 'tLBT_LvHist.RecordNo')
            ->where("approverid", $empid)
            ->where(function ($query) {
                $query->whereNull("tLBT_LvHist.is_deleted")
                    ->orWhere("tLBT_LvHist.is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("tLBT_LvHist.Cancelled")
                    ->orWhere("tLBT_LvHist.Cancelled", 0);
            })
            ->whereYear("DateFiled", ">", 2000)
            ->orderByDesc('DateFiled')
            ->get();

        $obt = OblApproval::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName)),division,positn,tLBT_ObHist.*")
            ->join('tEmployee', 'tLBT_4ApprOb.EmpId', '=', 'tEmployee.EmpId')
            ->join('tLBT_ObHist', 'tLBT_4ApprOb.RecordNo', '=', 'tLBT_ObHist.RecordNo')
            ->where("approverid", $empid)
            ->where(function ($query) {
                $query->whereNull("tLBT_ObHist.is_deleted")
                    ->orWhere("tLBT_ObHist.is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("tLBT_ObHist.Cancelled")
                    ->orWhere("tLBT_ObHist.Cancelled", 0);
            })
            ->where("ForLunch", 0)
            ->whereYear("DateFiled", ">", 2000)
            ->orderByDesc('DateFiled')
            ->get();

        $obl = OblApproval::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName)),division,positn,tLBT_ObLunch.*")
            ->join('tEmployee', 'tLBT_4ApprOb.EmpId', '=', 'tEmployee.EmpId')
            ->join('tLBT_ObLunch', 'tLBT_4ApprOb.RecordNo', '=', 'tLBT_ObLunch.RecordNo')
            ->where("approverid", $empid)
            ->where(function ($query) {
                $query->whereNull("tLBT_ObLunch.is_deleted")
                    ->orWhere("tLBT_ObLunch.is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("tLBT_ObLunch.Cancelled")
                    ->orWhere("tLBT_ObLunch.Cancelled", 0);
            })
            ->where("ForLunch", 1)
            ->whereYear("DateFiled", ">", 2000)
            ->orderByDesc('DateFiled')
            ->get();

        $ot = OtApproval::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName)),division,positn,tLBT_OtHist.*")
            ->join('tEmployee', 'tLBT_4ApprOt.EmpId', '=', 'tEmployee.EmpId')
            ->join('tLBT_OtHist', 'tLBT_4ApprOt.RecordNo', '=', 'tLBT_OtHist.RecordNo')
            ->where("approverid", $empid)
            ->where(function ($query) {
                $query->whereNull("tLBT_OtHist.is_deleted")
                    ->orWhere("tLBT_OtHist.is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("tLBT_OtHist.Cancelled")
                    ->orWhere("tLBT_OtHist.Cancelled", 0);
            })
            ->whereYear("DateFiled", ">", 2000)
            ->orderByDesc('DateFiled')
            ->get();

        $ut = UtApproval::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName)),division,positn,tLBT_UtHist.*")
            ->join('tEmployee', 'tLBT_4ApprUt.EmpId', '=', 'tEmployee.EmpId')
            ->join('tLBT_UtHist', 'tLBT_4ApprUt.RecordNo', '=', 'tLBT_UtHist.RecordNo')
            ->where("approverid", $empid)
            ->where(function ($query) {
                $query->whereNull("tLBT_UtHist.is_deleted")
                    ->orWhere("tLBT_UtHist.is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("tLBT_UtHist.Cancelled")
                    ->orWhere("tLBT_UtHist.Cancelled", 0);
            })
            ->whereYear("DateFiled", ">", 2000)
            ->orderByDesc('DateFiled')
            ->get();

        $wfh = WfhApproval::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName)),division,positn,tLBT_WfhHist.*")
            ->join('tEmployee', 'tLBT_4ApprWfh.EmpId', '=', 'tEmployee.EmpId')
            ->join('tLBT_WfhHist', 'tLBT_4ApprWfh.RecordNo', '=', 'tLBT_WfhHist.RecordNo')
            ->where("approverid", $empid)
            ->where(function ($query) {
                $query->whereNull("tLBT_WfhHist.is_deleted")
                    ->orWhere("tLBT_WfhHist.is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("tLBT_WfhHist.Cancelled")
                    ->orWhere("tLBT_WfhHist.Cancelled", 0);
            })
            ->whereYear("DateFiled", ">", 2000)
            ->orderByDesc('DateFiled')
            ->get();

        // $time =  AdjustmentApproval::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName)),division,positn,tDtrAdj.*")
        //     ->join('tEmployee', 'tAdjApproval.EmpId', '=', 'tEmployee.EmpId')
        //     ->join('tDtrAdj', function ($query) {
        //         $query->on("tDtrAdj.empid", "=", "tAdjApproval.EmpId")
        //             ->on("tDtrAdj.adjno", "=", "tAdjApproval.RecordNo");
        //     })
        //     ->where("tAdjApproval.approverid", $empid)
        //     ->take(50)
        //     ->get();

        // $payroll =  AdjustmentDetails::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName)),division,positn,tAdjRequest.*")
        //     ->join('tEmployee', 'tAdjDetail.EmpID', '=', 'tEmployee.EmpId')
        //     ->join('tAdjRequest', "tAdjRequest.adjid", "=", "tAdjDetail.adjid")
        //     ->where("tAdjDetail.Approver", $empid)
        //     ->take(50)
        //     ->get();

        $lateconsideration = LateArrivalConsideration::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName)),division,positn,tLBT_LateArrivalConsideration.*")
            ->join('tEmployee', 'tLBT_LateArrivalConsideration.EmpID', '=', 'tEmployee.EmpId')
            ->join('tLBT_4ApprLateArrivalConsideration', function ($query) {
                $query->on('tLBT_LateArrivalConsideration.RecordNo', '=', 'tLBT_4ApprLateArrivalConsideration.RecordNo')
                    ->on('tLBT_LateArrivalConsideration.EmpID', '=', 'tLBT_4ApprLateArrivalConsideration.EmpID');
            })
            ->where("tLBT_4ApprLateArrivalConsideration.ApproverID", $empid)
            ->whereYear("DateFiled", ">", 2000)
            ->where(function ($query) {
                $query->whereNull("tLBT_LateArrivalConsideration.is_deleted")
                    ->orWhere("tLBT_LateArrivalConsideration.is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("tLBT_LateArrivalConsideration.Cancelled")
                    ->orWhere("tLBT_LateArrivalConsideration.Cancelled", 0);
            })
            ->orderByDesc('DateFiled')
            ->get();

        $count = [
            [
                "id" => "crd",
                "count" => count($crd),
                "title" => "Change Rest Day"
            ],
            [
                "id" => "lv",
                "count" => count($lv),
                "title" => "Leave"
            ],
            // [
            //     "id" => "late",
            //     "count" => count($lateconsideration),
            //     "title" => "Late Arrival Consideration"
            // ],
            [
                "id" => "obt",
                "count" => count($obt),
                "title" => "Official Business Trip"
            ],
            [
                "id" => "obl",
                "count" => count($obl),
                "title" => "Official Business Lunch",
                "obl" => $obl
            ],
            [
                "id" => "ot",
                "count" => count($ot),
                "title" => "Overtime"
            ],
            // [
            //     "id" => "payroll",
            //     "count" => count($payroll),
            //     "title" => "Payroll Adjustment",
            // ],
            // [
            //     "id" => "time",
            //     "count" => count($time),
            //     "title" => "Time Adjustment",
            // ],
            [
                "id" => "ut",
                "count" => count($ut),
                "title" => "Undertime"
            ],
            [
                "id" => "wfh",
                "count" => count($wfh),
                "title" => "Work From Home"
            ],
        ];

        // "payroll" => $payroll, "time" => $time,
        $data = ["crd" => $crd, "late" => $lateconsideration, "lv" => $lv, "obt" => $obt, 'obl' => $obl, 'ot' => $ot,  "ut" => $ut, "wfh" => $wfh];

        return response()->json([...$data, "count" => $count]);
    }

    private function updateNextApprover($obj)
    {
        try {
            $today = Carbon::now();

            ["nextapprover" => $nextapprover, "request" => $request, "approver" => $approver, "table" => $table, "record" => $record] = $obj;

            DB::connection("pis")->table($table)->where("RecordNo", $record["RecordNo"])->where("EmpId", $record["EmpId"])->update([
                $obj["approved"] => $request->userid,
                "Remarks" => "Approved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                "forwardto" => $nextapprover
            ]);
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function updateDtr($empid, $dtr, $timeid)
    {
        try {
            return DtrBranch::upsert(
                [
                    [
                        'EmpId' => $empid,
                        'trdate' => Carbon::parse($dtr)->format("Y-m-d"),
                        'timeid' => $timeid
                    ]
                ],
                ["trdate", "EmpId"],
                ["timeid"]
            );
        } catch (Exception $e) {
            throw $e;
        }
    }

    private function getApproverColumn($application)
    {
        if ($application->Approved1 == 0) return "Approved1";
        if (isset($application->Approved2) && $application->Approved2 == 0) return "Approved2";
        if (isset($application->Approved3) && $application->Approved3 == 0) return "Approved3";
        if (isset($application->Approved4) && $application->Approved4 == 0) return "Approved4";
        return "Approved5";
    }

    public function approveCrd(Request $request)
    {

        $request->validate($this->rules());

        try {
            DB::connection("pis")->transaction(function () use ($request) {
                $today = Carbon::now();
                $approver = Employee::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName))")->where("EmpID", $request->userid)->first();

                foreach ($request->records as $record) {
                    $crd = CrdApplication::select("Approved1", "Approved2", "Approved3", "Approved4", "Approved5", "DateFiled", "date1", "timeid1", "date2", "timeid2", "reason")->where("RecordNo", $record['RecordNo'])->first();

                    $NextApprover = $this->getNextApprover($request->userid, $record['EmpId']);

                    if ($NextApprover != $request->userid && $NextApprover != null && $NextApprover != 0) {
                        CdrApproval::where("RecordNo", $record["RecordNo"])->update(["ApproverId" => $NextApprover, "DateForwarded" => $today->format("Y-m-d h:i:s")]);
                        $column = $this->getApproverColumn($crd);

                        $this->updateNextApprover(["nextapprover" => $NextApprover, "request" => $request, "record" => $record, "approver" => $approver, "table" => "tLBT_CdrHist", "approved" => $column]);
                        // -- Just incase
                        if ($column == "Approved5") CrdApplication::where("RecordNo", $record["RecordNo"])->update(["forwardto" => 0]);
                    }

                    if ($NextApprover == 0) {
                        CrdApplication::where("RecordNo", $record["RecordNo"])->where("EmpId", $record["EmpId"])->update([
                            "Approved5" => $request->userid,
                            "FinalStatus" => 1,
                            "Remarks" => "Approved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                            "forwardto" => 0
                        ]);

                        $this->updateDtr($record["EmpId"], $crd->date1, $crd->timeid1);
                        $this->updateDtr($record["EmpId"], $crd->date2, $crd->timeid2);

                        CdrApproval::where("RecordNo", $record["RecordNo"])->delete();
                    }

                    CrdStatus::where("RecordNo", $record["RecordNo"])->delete();

                    CrdStatus::insert([
                        'EmpId' => $record["EmpId"],
                        'RecordNo' => $record["RecordNo"],
                        'Remarks' => "CRD approved by " . $approver->cName
                    ]);
                }
            });

            return response()->json(["messsage" => "Successfully approved!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function approveLateConsideration(Request $request)
    {
        $request->validate($this->rules());
        try {
            DB::connection("pis")->transaction(function () use ($request) {
                $today = Carbon::now();
                $approver = Employee::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName))")->where("EmpID", $request->userid)->first();
                foreach ($request->records as $record) {
                    $logs = DtrBranch::select("in1", "out1", "in2", "out2")->whereDate("trdate", $record["trdate"])->where("empid", $record["EmpId"])->first();

                    if (!$logs || !$logs->in1) continue;

                    $NextApprover = $this->getNextApprover($request->userid, $record["EmpId"]);

                    if ($NextApprover != 0 && $NextApprover != null) {
                        if ($record["Approved1"] == 0) LateArrivalConsideration::where("RecordNo", $record["RecordNo"])->where("EmpId", $record["EmpId"])
                            ->update([
                                "Approved1" => $request->userid,
                                "Remarks" => "Approved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                            ]);
                        else if ($record["Approved2"] == 0) LateArrivalConsideration::where("RecordNo", $record["RecordNo"])->where("EmpId", $record["EmpId"])
                            ->update([
                                "Approved2" => $request->userid,
                                "Remarks" => "Approved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                            ]);
                        else if ($record["Approved3"] == 0) LateArrivalConsideration::where("RecordNo", $record["RecordNo"])->where("EmpId", $record["EmpId"])
                            ->update([
                                "Approved3" => $request->userid,
                                "Remarks" => "Approved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                            ]);
                        else LateArrivalConsideration::where("RecordNo", $record["RecordNo"])->where("EmpId", $record["EmpId"])
                            ->update([
                                "Remarks" => "Approved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                            ]);
                    }

                    // If current approver is final approver
                    if ($NextApprover == 0) {
                        LateConsiderationAprroval::where("RecordNo", $record["RecordNo"])->delete();

                        LateArrivalConsideration::where("RecordNo", $record["RecordNo"])->where("EmpId", $record["EmpId"])
                            ->update([
                                "Approved4" => $request->userid,
                                "Remarks" => "Approved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                                "FinalStatus" => 1
                            ]);
                    } else {
                        LateConsiderationAprroval::where("RecordNo", $record["RecordNo"])
                            ->update(["ApproverID" => $NextApprover, "DateForwarded" => Carbon::parse($today)->format("Y-m-d")]);
                    }
                }
            });
            return response()->json(["message" => "Late Arrival Consideration has been approved.", "status" => 201]);
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function approveLv(Request $request)
    {
        $request->validate($this->rules());
        try {
            DB::connection("pis")->transaction(function () use ($request) {
                $today = Carbon::now();
                $approver = Employee::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName))")->where("EmpID", $request->userid)->first();

                foreach ($request->records as $record) {
                    $lv = LeaveApplication::select("Approved1", "Approved2", "Approved3", "Approved4", "LeaveType", "OrigSched", "StartDate", "EndDate", "NoOfDays", "Reason", "DateFiled", "ApproverNote")->where("RecordNo", $record["RecordNo"])->first();

                    $NextApprover = $this->getNextApprover($request->userid, $record['EmpId']);

                    if ($NextApprover != 0 && $NextApprover != null) {
                        $column = $this->getApproverColumn($lv);
                        $this->updateNextApprover(["nextapprover" => $NextApprover, "request" => $request, "record" => $record, "approver" => $approver, "table" => "tLBT_LvHist", "approved" => $column]);
                        // -- Just incase
                        if ($column == "Approved5") LeaveApplication::where("RecordNo", $record["RecordNo"])->update(["forwardto" => 0]);

                        //-- Avoid conflict
                        if ($NextApprover == $request->userid) {
                            LeaveApplication::where("RecordNo", $record["RecordNo"])->update([
                                "forwardto" => $NextApprover
                            ]);
                        }

                        // -- Every time someone approve
                        LeaveApplication::where("EmpId", $record['EmpId'])->where("RecordNo", $record["RecordNo"])->update([
                            "LastApprover" => "Approved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                        ]);

                        LeaveApproval::where("RecordNo", $record["RecordNo"])->update(["ApproverId" => $NextApprover, "DateForwarded" => Carbon::parse($today)->format("Y-m-d h:i:s")]);
                    }

                    // If current approver is final approver
                    if ($NextApprover == 0 || $NextApprover == null) {
                        $excess = 0;
                        if (trim($record["LeaveType"]) == "VL" || trim($record["LeaveType"]) == "EL") {
                            $mgt = LvMgt::where("empid", $record['EmpId'])->whereRaw("(LEFT(lvtype,9)='EMERGENCY' OR (LEFT(lvtype,8)='VACATION'  AND filedate>dfrom))")->get();
                            $excess = count($mgt) > 5 ? 1 : 0;
                            if ($record["ApproverNote"] != "YES") {
                                ScheduledVL::where("EmpId", $record['EmpId'])->where("SchedDate", $record["OrigSched"])->where("NewSched", $record["StartDate"])->update([
                                    "LvUsed" => DB::raw("Disapproved"),
                                    "Disapproved" => 0
                                ]);
                            }
                        }
                        LeaveApplication::where("EmpId", $record['EmpId'])->where("RecordNo", $record["RecordNo"])->update([
                            "Approved5" => $request->userid,
                            "FinalStatus" => 1,
                            "LastApprover" => "Approved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                            "forwardto" => 0
                        ]);

                        // Naka comment na pala to
                        // DtrBranch::where("EmpId", $record['EmpId'])->whereDate("trdate", $record["StartDate"])->update([
                        //     "modified" => 0
                        // ]);

                        if (trim($record["LeaveType"]) == "EL") {
                            $paytype = $excess == 1 ? "No" : "Yes";
                            $status = $excess == 1 ? 1 : 0;

                            LvMgt::insert([
                                "EmpId" => $record['EmpId'],
                                "LvType" => $this->leaves($record["LeaveType"]),
                                "dFrom" => $lv->StartDate,
                                "dTo" => $lv->EndDate,
                                "NumDays" => $lv->NoOfDays,
                                "Description" => $lv->Reason,
                                "FileDate" => $lv->DateFiled,
                                "LStatus" => "Approved",
                                "DeptMgrStatus" => "Approved",
                                "HROStatus" => "Approved",
                                "PayType" => $paytype,
                                "Done" => $status,
                                'referenceno' => $record["RecordNo"]
                            ]);
                        } else {
                            if (trim($record["LeaveType"]) == "VL") {
                                $paytype = Carbon::parse($lv->StartDate)->gte($lv->DateFiled) ? "No" : "Yes";
                                $status = Carbon::parse($lv->StartDate)->gte($lv->DateFiled) ? 1 : 0;
                            }

                            if (trim($record["LeaveType"]) != "FL") {
                                LvMgt::insert([
                                    "EmpId" => $record['EmpId'],
                                    "LvType" => $this->leaves($record["LeaveType"]),
                                    "dFrom" => $lv->StartDate,
                                    "dTo" => $lv->EndDate,
                                    "NumDays" => $lv->NoOfDays,
                                    "Description" => $lv->Reason,
                                    "FileDate" => $lv->DateFiled,
                                    "LStatus" => "Approved",
                                    "DeptMgrStatus" => "Approved",
                                    "HROStatus" => "Approved",
                                    "PayType" => "Yes",
                                    "Done" => 0,
                                    'referenceno' => $record["RecordNo"]
                                ]);
                            } else {
                                $lvhist = LeaveApplication::select("RecordNo", "DateFiled", "LeaveType", "StartDate", "EndDate", "NoOfDays", "Reason")
                                    ->where("EmpId", $record['EmpId'])
                                    ->where("StartDate", $lv->StartDate)
                                    ->where("EndDate", $lv->EndDate)
                                    ->first();

                                DateAdjustment::insert([
                                    "empid" => $record['EmpId'],
                                    "dateModified" => Carbon::parse($lvhist->StartDate)->format("m/d/Y"),
                                    "remarks" => Carbon::parse($lvhist->StartDate)->format("md") . '' . $lvhist->RecordNo . '' . $lvhist->NoOfDays . '' . Carbon::parse($lvhist->EndDate)->format("md") . '' . $lvhist->LeaveType . '-' . $lvhist->Reason . '-' . Carbon::parse($lvhist->StartDate)->format("m/d/Y") . '-' . Carbon::parse($lvhist->EndDate)->format("m/d/Y"),
                                    "posted" => 1,
                                    "trdate" => Carbon::parse($lvhist->DateFiled)->format("m/d/Y")
                                ]);
                            }
                        }
                        LeaveApproval::where("RecordNo", $record["RecordNo"])->delete();
                    }

                    LeaveStatus::where("RecordNo", $record["RecordNo"])->delete();
                    LeaveStatus::insert([
                        'EmpId' => $record['EmpId'],
                        'RecordNo' => $record["RecordNo"],
                        'Remarks' => trim($record["LeaveType"]) . " approved by " . $approver->cName,
                    ]);
                }
            });

            return response()->json(["message" => "Leave has been approved.", "status" => 201]);
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function approveOBL(Request $request)
    {
        $request->validate($this->rules());

        try {
            DB::transaction(function () use ($request) {
                $today = Carbon::now();
                $approver = Employee::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName))")->where("EmpID", $request->userid)->first();

                foreach ($request->records as $record) {
                    $userid = $request->userid;

                    if ($record["Approved1"] == 0) {
                        OblApplication::where("RecordNo", $record["RecordNo"])->where("EmpId", $record["EmpID"])->update([
                            "Approved1" => $userid,
                            "Remarks" => "Approved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia")
                        ]);
                    } else if ($record["Approved2"] == 0) {
                        OblApplication::where("RecordNo", $record["RecordNo"])->where("EmpId", $record["EmpID"])->update([
                            "Approved1" => $userid,
                            "Remarks" => "Approved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia")
                        ]);
                    }

                    OblApproval::where("RecordNo", $record["RecordNo"])->where("ForLunch", 1)->delete();
                    OblApplication::where("RecordNo", $record["RecordNo"])->where("EmpId", $record["EmpID"])->update([
                        "Approved3" => $userid,
                        "FinalStatus" => 1,
                        "Remarks" => "Approved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia")
                    ]);

                    OBStatus::where("RecordNo", $record["RecordNo"])->where("ForLunch", 1)->delete();

                    OBStatus::insert([
                        'EmpId' => $record["EmpID"],
                        'RecordNo' => $record["RecordNo"],
                        'Remarks' => "OB approved by " . $approver->cName,
                        "ForLunch" => 1
                    ]);
                }
            });

            return response()->json(["messsage" => "Successfully approved!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


    public function approveOBT(Request $request)
    {
        $request->validate($this->rules());

        try {
            DB::transaction(function () use ($request) {
                $today = Carbon::now();
                $userid = $request->userid;
                foreach ($request->records as $record) {
                    $approver = Employee::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName))")->where("EmpID", $request->userid)->first();

                    $obt = ObApplication::select("Approved1", "Approved2", "Approved3", "Approved4", "Approved5", "DateFiled", "DepDate", "EstNoDays", "ActNoDays", "ArvDate", "ArvDateEdit", "Purpose", "ContactName", "EmpId", "Origin", "Destination")->where("RecordNo", $record["RecordNo"])->first();
                    $ActNoDays = $record["ActNoDays"] <= 0 ? $record["EstNoDays"] : $record["ActNoDays"];

                    $NextApprover = $this->getNextApprover($userid, $record['EmpId']);

                    if ($NextApprover != 0  && $NextApprover != null) {
                        OblApproval::where("RecordNo", $record["RecordNo"])->update(["ApproverId" => $NextApprover, "DateForwarded" => $today->format("Y-m-d h:i:s")]);

                        $column = $this->getApproverColumn($obt);
                        $this->updateNextApprover(["nextapprover" => $NextApprover, "request" => $request, "record" => $record, "approver" => $approver, "table" => "tLBT_OBHist", "approved" => $column]);
                        // -- Just incase
                        if ($column == "Approved5") ObApplication::where("RecordNo", $record["RecordNo"])->update(["forwardto" => 0]);
                    }

                    if ($NextApprover == 0 || $NextApprover == null) {
                        ObApplication::where("RecordNo", $record["RecordNo"])->where("EmpId", $record["EmpId"])->update([
                            "Approved5" => $userid,
                            "FinalStatus" => 1,
                            "Remarks" => "Approved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                            "forwardto" => 0
                        ]);
                        OblApproval::where("RecordNo", $record["RecordNo"])->where("ForLunch", 0)->delete();

                        $lvl = Employee::where("empid", $userid)->first();

                        if ($lvl->LevelID <= 2) {
                            if ($obt->EstNoDays == 1) {
                                $execArvDate = Carbon::parse($record["DepDate"])->format("Y-m-d");
                            } else if ($record["EstNoDays"] >= 2) {
                                $execArvDate = Carbon::parse($record["DepDate"])->addDays(intval($record["EstNoDays"]) - 1)->format("Y-m-d");
                            } else {
                                $execArvDate = $today->format('Y-m-d H:i');
                            }
                        } else {
                            $execArvDate = $today->format('Y-m-d H:i');
                        }

                        FieldWork::insert([
                            "EmpId" => $record["EmpId"],
                            "OrigLoc" => $record["Origin"],
                            "DestLoc" => $record["Destination"],
                            "dFrom" => $record["DepDate"],
                            "bDepTime" => $record["DepDate"],
                            "EstNumDays" => $record["EstNoDays"],
                            "Description" => $record["Purpose"],
                            "FileDate" => $record["DateFiled"],
                            "HROStatus" => "Approved",
                            "ActNumDaysDuty" => $ActNoDays,
                            "ActNumDaysAll" => $ActNoDays,
                            "dDepDate" => $record["DepDate"],
                            "dDepTime" => $record["DepDate"],
                            "dArvDate" => $record["ArvDate"],
                            "dArvTime" => $record["ArvDate"],
                            "ConPer" => str_replace("/", "|", $record["ContactName"]),
                            "Done" => 0,
                            "ExecArvDate" => $execArvDate,
                            'ReferenceNo' => $record["RecordNo"]
                        ]);

                        FieldWork::where("ArvDateEdit", "1900-01-01 00:00:00.000")->update(["ArvDateEdit" => null]);
                        FieldWork::where("dArvDate", "1900-01-01 00:00:00.000")->where("dArvTime", "1900-01-01 00:00:00.000")->update(["dArvDate" => null, "dArvTime" => null]);
                    }

                    OBStatus::where("RecordNo", $record["RecordNo"])->where("ForLunch", 0)->delete();

                    OBStatus::insert([
                        'EmpId' => $record["EmpId"],
                        'RecordNo' => $record["RecordNo"],
                        'Remarks' => "OB approved by " . $approver->cName
                    ]);
                }
            });
            return response()->json(["messsage" => "Successfully approved!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function approveOt(Request $request)
    {
        $request->validate($this->rules());

        try {
            DB::transaction(function () use ($request) {
                $today = Carbon::now();

                $approver = Employee::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName))")->where("EmpID", $request->userid)->first();

                foreach ($request->records as $record) {
                    $ot = OtApplication::select("Approved1", "Approved2", "Approved3", "Approved4", "Approved5", "DateFiled", "OtDate", "trdate", "StartTime", "EndTime", "Purpose")->where("RecordNo", $record["RecordNo"])->first();

                    $NextApprover = $this->getNextApprover($request->userid, $record['EmpId']);

                    if ($NextApprover != 0  && $NextApprover != null) {
                        OtApproval::where("RecordNo", $record["RecordNo"])->update(["ApproverId" => $NextApprover, "DateForwarded" => $today->format("Y-m-d h:i:s")]);

                        $column = $this->getApproverColumn($ot);
                        $this->updateNextApprover(["nextapprover" => $NextApprover, "request" => $request, "record" => $record, "approver" => $approver, "table" => "tLBT_OBHist", "approved" => $column]);
                        // -- Just incase
                        if ($column == "Approved5") ObApplication::where("RecordNo", $record["RecordNo"])->update(["forwardto" => 0]);
                    }

                    if ($NextApprover == 0 || $NextApprover == null) {
                        OtApplication::where("RecordNo", $record["RecordNo"])->where("EmpId", $record["EmpId"])->update([
                            "Approved5" => $request->userid,
                            "FinalStatus" => 1,
                            "Remarks" => "Approved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                            "forwardto" => 0
                        ]);

                        OverTime::insert([
                            'EmpId' => $record["EmpId"],
                            'FylDate' => $record["DateFiled"],
                            'OvDate' => $record["OtDate"],
                            'tFrom' => Carbon::parse($record["StartTime"])->format("m/d/Y H:i"),
                            'tTo' => Carbon::parse($record["EndTime"])->format("m/d/Y H:i"),
                            'OvPurpose'  => $record["Purpose"],
                            'OvStatus' => "Approved",
                            'HROStatus' => "Approved",
                            'Done' => 0,
                            'trdate' => $record["trdate"],
                            'referenceno' => $record["RecordNo"]
                        ]);
                        OtApproval::where("RecordNo", $record["RecordNo"])->delete();
                    }

                    OtStatus::where("RecordNo", $record["RecordNo"])->delete();

                    OtStatus::insert([
                        'EmpId' => $record["EmpId"],
                        'RecordNo' => $record["RecordNo"],
                        'Remarks' => "OT approved by " . $approver->cName
                    ]);
                }
            });

            return response()->json(["messsage" => "Successfully approved!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function approveUt(Request $request)
    {
        $request->validate($this->rules());

        try {
            DB::transaction(function () use ($request) {
                $today = Carbon::now();
                $userid = $request->userid;
                foreach ($request->records as $record) {
                    $approver = Employee::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName))")->where("EmpID", $userid)->first();
                    $ut = UtApplication::select(DB::raw("CASE WHEN Approved1 = " . $userid . " THEN Approved1
                        WHEN Approved2 = " . $userid . " THEN Approved2
                        WHEN Approved3 = " . $userid . " THEN Approved3
                        WHEN Approved4 = " . $userid . " THEN Approved4
                        WHEN Approved5 = " . $userid . " THEN Approved5
                        ELSE 0 END NextApprover"), "Approved1", "Approved2", "Approved3", "Approved4", "Approved5", "DateFiled", "reason")->where("RecordNo", $record["RecordNo"])->first();

                    $NextApprover = $this->getNextApprover($userid, $record['EmpId']);

                    if ($NextApprover != 0  && $NextApprover != null) {
                        UtApproval::where("RecordNo", $record["RecordNo"])->update(["ApproverId" => $NextApprover]);

                        $column = $this->getApproverColumn($ut);
                        $this->updateNextApprover(["nextapprover" => $NextApprover, "request" => $request, "record" => $record, "approver" => $approver, "table" => "tLBT_UTHist", "approved" => $column]);
                        // -- Just incase
                        if ($column == "Approved5") ObApplication::where("RecordNo", $record["RecordNo"])->update(["forwardto" => 0]);
                    }

                    if ($NextApprover == 0 || $NextApprover == null) {
                        UtApplication::where("RecordNo", $record["RecordNo"])->where("EmpId", $record["EmpId"])->update([
                            "Approved5" => $userid,
                            "FinalStatus" => 1,
                            "Remarks" => "Approved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                            "forwardto" => 0
                        ]);
                        UtApproval::where("RecordNo", $record["RecordNo"])->delete();
                    }

                    UtStatus::where("RecordNo", $record["RecordNo"])->delete();

                    UtStatus::insert([
                        'EmpId' => $record["EmpId"],
                        'RecordNo' => $record["RecordNo"],
                        'Remarks' => "UT approved by " . $approver->cName
                    ]);
                }
            });
            return response()->json(["messsage" => "Successfully approved!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function approveWfh(Request $request)
    {
        $request->validate($this->rules());

        try {
            DB::transaction(function () use ($request) {
                $today = Carbon::now();

                foreach ($request->records as $record) {
                    $userid = $request->userid;
                    $approver = Employee::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName))")->where("EmpID", $userid)->first();
                    $wfh = WfhApplication::select(DB::raw("CASE WHEN Approved1 = " . $userid . " THEN Approved1
                        WHEN Approved2 = " . $userid . " THEN Approved2
                        WHEN Approved3 = " . $userid . " THEN Approved3
                        WHEN Approved4 = " . $userid . " THEN Approved4
                        WHEN Approved5 = " . $userid . " THEN Approved5
                        ELSE 0 END NextApprover"), "Approved1", "Approved2", "Approved3", "Approved4", "Approved5", "DateFiled", "Projcode", "wfhDate", "StartTime", "EndTime")->where("RecordNo", $record["RecordNo"])->first();

                    $NextApprover = $this->getNextApprover($userid, $record['EmpId']);

                    if ($NextApprover != 0  && $NextApprover != null) {
                        WfhApproval::where("EmpId", $record["EmpId"])->where("RecordNo", $record["RecordNo"])->update([
                            "ApproverId" => $NextApprover,
                            "DateForwarded" => $today->format("Y-m-d h:i:s")
                        ]);

                        $column = $this->getApproverColumn($wfh);
                        $this->updateNextApprover(["nextapprover" => $NextApprover, "request" => $request, "record" => $record, "approver" => $approver, "table" => "tLBT_WfhHist", "approved" => $column]);
                        // -- Just incase
                        if ($column == "Approved5") WfhApplication::where("RecordNo", $record["RecordNo"])->update(["forwardto" => 0]);
                    }

                    if ($NextApprover == 0 || $NextApprover == null) {
                        WfhApplication::where("RecordNo", $record["RecordNo"])->where("EmpId", $record["EmpId"])->update([
                            "Approved5" => $userid,
                            "Remarks" => "Approved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                            "forwardto" => 0,
                            "appr1date" => Carbon::parse($today)->format("Y-m-d"),
                            "FinalStatus" => 1
                        ]);

                        if ($wfh->Projcode) WFH::firstOrCreate([
                            'Projcode' => $wfh->Projcode,
                            'referenceno' => $record["RecordNo"]
                        ], [
                            'trdate' => $wfh->StartTime,
                            'noofday' => 1,
                        ]);

                        WfhApproval::where("RecordNo", $record["RecordNo"])->delete();
                    }

                    WfhStatus::where("RecordNo", $record["RecordNo"])->delete();
                    WfhStatus::insert([
                        "EmpId" => $record["EmpId"],
                        "RecordNo" => $record["RecordNo"],
                        "Remarks" => "WFH approved by " . $approver->cName
                    ]);
                }
            });
            return response()->json(["messsage" => "Successfully approved!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function disapproveCrd(Request $request)
    {
        $request->validate($this->rules());

        try {
            DB::transaction(function () use ($request) {
                $today = Carbon::now();
                foreach ($request->records as $record) {
                    $approver = Employee::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName))")->where("EmpID", $request->userid)->first();

                    CrdApplication::where("RecordNo", $record["RecordNo"])->update([
                        "FinalStatus" => 2,
                        "Remarks" => "Disapproved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                        "forwardto" => 0
                    ]);
                    CdrApproval::where("RecordNo", $record["RecordNo"])->delete();
                    CrdStatus::where("RecordNo", $record["RecordNo"])->delete();
                    CrdStatus::insert([
                        'EmpId' => $record["EmpId"],
                        'RecordNo' => $record["RecordNo"],
                        'Remarks' => "CRD disapproved by " . $approver->cName
                    ]);
                }
            });

            return response()->json(["messsage" => "Successfully disapproved!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function disapproveLateConsideration(Request $request)
    {
        $request->validate($this->rules());
        try {
            DB::connection("pis")->transaction(function () use ($request) {
                $today = Carbon::now();
                foreach ($request->records as $record) {
                    $approver = Employee::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName))")->where("EmpID", $request->userid)->first();
                    LateConsiderationAprroval::where("RecordNo", $record["RecordNo"])->delete();
                    LateArrivalConsideration::where("RecordNo", $record["RecordNo"])->where("EmpId", $record["EmpId"])
                        ->update([
                            "FinalStatus" => 2,
                            "Remarks" => "Disapproved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                        ]);
                }
            });
            return response()->json(["messsage" => "Successfully disapproved!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function disapproveLv(Request $request)
    {
        $request->validate($this->rules());
        try {
            DB::transaction(function ()  use ($request) {
                $today = Carbon::now();
                foreach ($request->records as $record) {
                    $approver = Employee::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName))")->where("EmpID", $request->userid)->first();

                    LeaveApplication::where("RecordNo", $record["RecordNo"])->update([
                        "FinalStatus" => 2,
                        "LastApprover" => "Disapproved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                        "forwardto" => 0
                    ]);

                    LeaveApproval::where("RecordNo", $record["RecordNo"])->delete();
                    LeaveStatus::where("RecordNo", $record["RecordNo"])->delete();
                    LeaveStatus::insert([
                        'EmpId' => $record["EmpId"],
                        'RecordNo' => $record["RecordNo"],
                        'Remarks' => trim($record["LeaveType"]) . " disapproved by " . $approver->cName
                    ]);

                    if (strtolower(trim($record["LeaveType"])) == 'vl' || strtolower(trim($record["LeaveType"])) == 'el') {
                        ScheduledVL::where("EmpId", $record["EmpId"])->where("SchedDate", $record["OrigSched"])->where("NewSched", $record["StartDate"])->update([
                            "Remaining" => DB::raw("Remaining+Disapproved"),
                            "Disapproved" => 0
                        ]);
                    }
                }
            });
            return response()->json(["messsage" => "Successfully disapproved!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function disapproveOBL(Request $request)
    {
        $request->validate($this->rules());

        try {
            DB::transaction(function ()  use ($request) {
                $today = Carbon::now();
                foreach ($request->records as $record) {
                    $approver = Employee::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName))")->where("EmpID", $request->userid)->first();

                    OblApplication::where("RecordNo", $record["RecordNo"])->update([
                        "FinalStatus" => 2,
                        "Remarks" => "Disapproved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                    ]);

                    OblApproval::where("RecordNo", $record["RecordNo"])->where("ForLunch", 1)->delete();
                    OBStatus::where("RecordNo", $record["RecordNo"])->where("ForLunch", 1)->delete();
                    OBStatus::insert([
                        'EmpId' => $record["EmpId"],
                        'RecordNo' => $record["RecordNo"],
                        'Remarks' => "OB Lunch disapproved by " . $approver->cName,
                        "ForLunch" => 1
                    ]);
                }
            });
            return response()->json(["messsage" => "Successfully disapproved!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function disapproveOBT(Request $request)
    {
        $request->validate($this->rules());

        try {
            DB::transaction(function () use ($request) {
                $today = Carbon::now();
                foreach ($request->records as $record) {
                    $approver = Employee::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName))")->where("EmpID", $request->userid)->first();

                    ObApplication::where("RecordNo", $record["RecordNo"])->update([
                        "FinalStatus" => 2,
                        "Remarks" => "Disapproved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                    ]);

                    OblApproval::where("RecordNo", $record["RecordNo"])->where("ForLunch", 0)->delete();
                    OBStatus::where("RecordNo", $record["RecordNo"])->where("ForLunch", 0)->delete();
                    OBStatus::insert([
                        'EmpId' => $record["EmpId"],
                        'RecordNo' => $record["RecordNo"],
                        'Remarks' => "OB disapproved by " . $approver->cName,
                        "ForLunch" => 0
                    ]);
                }
            });
            return response()->json(["messsage" => "Successfully disapproved!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function disapproveOT(Request $request)
    {
        $request->validate($this->rules());
        try {
            DB::transaction(function () use ($request) {
                $today = Carbon::now();
                foreach ($request->records as $record) {
                    $approver = Employee::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName))")->where("EmpID", $request->userid)->first();

                    OtApplication::where("RecordNo", $record["RecordNo"])->update([
                        "FinalStatus" => 2,
                        "Remarks" => "Disapproved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                        "forwardto" => 0
                    ]);

                    OtApproval::where("RecordNo", $record["RecordNo"])->delete();
                    OtStatus::where("RecordNo", $record["RecordNo"])->delete();
                    OtStatus::insert([
                        'EmpId' => $record["EmpId"],
                        'RecordNo' => $record["RecordNo"],
                        'Remarks' => "OT disapproved by " . $approver->cName
                    ]);
                }
            });
            return response()->json(["messsage" => "Successfully disapproved!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function disapproveUT(Request $request)
    {
        $request->validate($this->rules());

        try {
            DB::transaction(function () use ($request) {
                $today = Carbon::now();
                foreach ($request->records as $record) {
                    $approver = Employee::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName))")->where("EmpID", $request->userid)->first();

                    UtApplication::where("RecordNo", $record["RecordNo"])->update([
                        "FinalStatus" => 2,
                        "Remarks" => "Disapproved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                        "forwardto" => 0
                    ]);

                    UtApproval::where("RecordNo", $record["RecordNo"])->delete();
                    UtStatus::where("RecordNo", $record["RecordNo"])->delete();
                    UtStatus::insert([
                        'EmpId' => $record["EmpId"],
                        'RecordNo' => $record["RecordNo"],
                        'Remarks' => "OT disapproved by " . $approver->cName
                    ]);
                }
            });
            return response()->json(["messsage" => "Successfully disapproved!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function disapproveWfh(Request $request)
    {
        $request->validate($this->rules());
        try {
            DB::transaction(function () use ($request) {
                $today = Carbon::now();
                foreach ($request->records as $record) {
                    $approver = Employee::selectRaw("cName=(RTRIM(LName)+', '+RTRIM(FName))")->where("EmpID", $request->userid)->first();

                    WfhApplication::where("RecordNo", $record["RecordNo"])->update([
                        "FinalStatus" => 2,
                        "Remarks" => "Disapproved by " . $approver->cName . " on " . Carbon::parse($today)->format("M d Y h:ia"),
                        "forwardto" => 0
                    ]);

                    WfhApproval::where("RecordNo", $record["RecordNo"])->delete();
                    WfhStatus::where("RecordNo", $record["RecordNo"])->delete();
                    WfhStatus::insert([
                        'EmpId' => $record["EmpId"],
                        'RecordNo' => $record["RecordNo"],
                        'Remarks' => "OT disapproved by " . $approver->cName
                    ]);
                }
            });
            return response()->json(["messsage" => "Successfully disapproved!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollback();
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getFinalApprover($empid)
    {
        return LBTUsers::select(DB::raw("CASE WHEN Executive3 != 0 THEN Executive3
        WHEN Executive2 != 0 THEN Executive2
        WHEN Executive1 != 0 THEN Executive1
        WHEN Manager != 0 THEN Manager
        WHEN Supervisor != 0 THEN Supervisor
        END as FinalApprover"))->where('EmpId', $empid)->first();
    }
}
