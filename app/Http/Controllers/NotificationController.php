<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\AdjustmentApproval;
use App\Models\AdjustmentDetails;
use App\Models\Applicant;
use App\Models\BoxToolHead;
use App\Models\CdrApproval;
use App\Models\Concerns;
use App\Models\Employee;
use App\Models\EmployeeExit;
use App\Models\HelpDeskNotification;
use App\Models\IDScheduling;
use App\Models\LateConsiderationAprroval;
use App\Models\LeaveApproval;
use App\Models\LeaveEditRequest;
use App\Models\NonReportingEmployees;
use App\Models\Notification;
use App\Models\ObApplication;
use App\Models\OblApproval;
use App\Models\OtApproval;
use App\Models\PermanentRD;
use App\Models\ScheduledLeave;
use App\Models\SkeletalApprover;
use App\Models\SkipLevelEvaluation;
use App\Models\SystemNotification;
use App\Models\UtApproval;
use App\Models\WfhApproval;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends Controller
{
    public function formatNotif($count, $type)
    {
        $message = "";
        switch ($type) {
            case "timeadj":
                $message = "Time Adjustment Approval";
                break;
            case "rd":
                $message = "Rest Day Approval";
                break;
            case "idsched":
                $message = "Time Scheduling Approval";
                break;
            case "coe":
                $message = "New COE Request";
                break;
            case "payroll":
                $message  = "Payroll Adjustment Approval";
                break;
            case "exit":
                $message = "Exit Interview Monitoring";
                break;
            case "exitinterview":
                $message = "Exit Interview";
                break;
            case "obarrival":
                $message = "OB Arrival";
                break;
            case "empeval":
                $message = "Employee Evaluation";
                break;
            case "crd_edit":
                $message = "CRD Edit Approval";
                break;
            case "permanentrd":
                $message = "Rest Day Approval";
                break;
            case "skeletal":
                $message = "Skeletal Schedule Approval";
                break;
            case "staffsched":
                $message = "Staff Schedule for Approval";
                break;
            case "stafftosupeval":
                $message = "Staff to Supervisor Assessment";
                break;
            case "susentry":
                $message = "Suspension Entry for Approval";
                break;
            case "trainingeval":
                $message = "Training Feedback Form";
                break;
            case "event":
                $message = "Event Feedback Form";
                break;
            case "entryinterview":
                $message = "Entry Interview";
                break;
            case "refinalization":
                $message = "Request for Refinalization";
                break;
            case "leaverequest":
                $message = "Requests for Edit of Leave Application";
                break;
            case "nonreportingemployee":
                $message = "Non Reporting Employees";
                break;
            case "calamityenrollment":
                $message = "Calamity Fund Enrollment";
                break;
                // case "helpdesk":
                //     $message = "Pending Concerns";
                //     break;
        }

        return (object) ["count" => $count, "message" => $message, "type" => $type];
    }
    public function getNotification($empid)
    {
        $employee = Employee::select("Department", "levelid", "Division")->where("EmpID", $empid)->first();
        $notification = [];

        if ((trim($employee->Department) === "FINANCE" || trim($employee->Department) === "Finance") && trim($employee->Division) === "Eternal Gardens - Head Office") {
            $or = $this->getORNotification($empid);
            if ($or) array_push($notification, $or);
        }

        // if (trim($employee->Department) === "MIS") {
        //     $helpdesk = Concerns::where("posted", 0)->count();
        //     if ($helpdesk) array_push($notification, $this->formatNotif($helpdesk, "helpdesk"));
        // }

        if (trim($employee->Department) == "MIS" || str_contains(trim($employee->Department), "Engineering")) {
            array_push($notification, ["count" => 1, "message" => "Pending Daily Accomplishment Report", "type" => "wair"]);
        }

        $lvobotwfh = $this->getApprovalNofication($empid);

        if ($lvobotwfh->count > 0) {
            array_push($notification, ...$lvobotwfh->info);
        }

        if (trim($employee->Department) === "HRMD" || $employee->levelid <= 3) {


            $adj = AdjustmentApproval::where("approverid", $empid)->count();
            $rd = PermanentRD::where("approverid", $empid)->count();
            $timeid = IDScheduling::where("approverid", $empid)->count();
            $payroll = AdjustmentDetails::where("Approver", $empid)->count();
            // $sysnotif = SystemNotification::select("message", "url")->where("empId", $empid)->where("seen", 0)->get();
            $applicant = Applicant::select("mrfid", "id")->where(function ($query) {
                $query->whereRaw("preEmpDateTo BETWEEN DATEADD(DAY, -3, GETDATE()) AND GETDATE()")
                    ->whereRaw("preEmpDateTo is not null or preEmpDateTo = ''");
            })
                ->orWhere(function ($query) {
                    $query->whereRaw("targetHiringdate BETWEEN DATEADD(DAY, -3, GETDATE()) AND GETDATE()")
                        ->whereRaw("targetHiringdate is not null or targetHiringdate = ''");
                })->orderByDesc("id")
                ->first();

            $schedlvl = ScheduledLeave::select("leaveFrom")->where("empid", $empid)->whereIN(DB::raw("datediff(day, cast(getdate() as date),cast(leaveFrom as date))"), [7, 6, 5, 4, 3, 2, 1])->where("isRescheduled", 2)->orderBy("leaveFrom")->first();

            $refinalization = $this->getRefinalizationAppoval($empid);

            $eval = $this->getEmployeeEvaluation($empid);
            if ($eval) array_push($notification, $this->formatNotif($eval, "empeval"));
            if ($adj) array_push($notification, $this->formatNotif($adj, "timeadj"));
            if ($rd) array_push($notification, $this->formatNotif($rd, "rd"));
            if ($timeid) array_push($notification, $this->formatNotif($timeid, "idsched"));
            if ($payroll) array_push($notification, $this->formatNotif($payroll, "payroll"));
            if ($refinalization) array_push($notification, $this->formatNotif($refinalization, "refinalization"));

            if ($schedlvl) {
                array_push($notification, (object) ["count" => 1, "message" => "Incoming Scheduled Leave (" . Carbon::parse($schedlvl->leaveFrom)->format("j F") . ")", "type" => "schedlv"]);
            }
            if ($applicant) {
                array_push($notification, (object) ["count" => 1, "message" => "Deadline of Applicant with id# " . $applicant->id, "type" => "applicant/" . $applicant->mrifd . "/" . $applicant->id . "/" . $empid]);
            }
        }

        $crd_edit = Db::connection("pis")->table("table_crd_edit_approval")->where("status", 0)->where("forwardto", $empid)->count();
        if ($crd_edit) array_push($notification, $this->formatNotif($crd_edit, "crd_edit"));

        // $hd = $this->getHelpDeskNotification($empid);
        // if (count($hd) > 0) {
        //     array_push($notification, ...$hd);
        // }

        $ob = new ObApplicationController();

        $obt = count($ob->getForObArrival($empid));
        if ($obt) array_push($notification, $this->formatNotif($obt, "obarrival"));

        $others = $this->otherNotification($empid);
        if (count($others) > 0) array_push($notification, ...$others);

        return $notification;
    }

    public function addNotification($request)
    {
        $latest = HelpDeskNotification::latest()->first();
        return HelpDeskNotification::create($request + ["notifId" => (int) $latest->notifId + 1, "seen" => 0]);
    }

    private function otherNotification($empid)
    {
        $notification = [];
        $currentYear = Carbon::now()->format("Y");
        $permanentrd = PermanentRD::where("approverid", $empid)->count();
        $skeletal = SkeletalApprover::where("Approver", $empid)->count();
        $staffsched = DB::table("pis.dbo.tbl_staff_scheduling")->where("approver", $empid)->where("status", 0)->count();
        $susentry = DB::table("pis.dbo.tLBT_SuspensionHist")->where("forwardto", $empid)->where("FinalStatus", 0)->count();
        $stafftosupeval = DB::table("pis.dbo.tStaffToSupEval")->where("empid", $empid)->where("posted", 0)->orderByDesc("id")->first();
        $trainingeval = DB::connection("pis")->table("table_training_and_eval_head as head")
            ->select("head.event_id")
            ->leftJoin("table_training_and_eval_body as body", "head.event_id", "=", "body.event_id")
            ->where("body.empid", $empid)
            ->where("body.status", 0)
            ->where("head.event_date_time", "<=", Carbon::now()->format("Y-m-d"))
            ->orderByDesc("id")
            ->first();

        $event = DB::connection("pis")->table("table_event_head as head")
            ->leftJoin("table_event_body as body", "head.event_id", "=", "body.event_id")
            ->where("body.empid", $empid)
            ->where("body.status", 0)
            ->where("head.event_date_time", "<=", Carbon::now()->format("Y-m-d"))
            ->orderByDesc("id")
            ->first();

        $entryinterview = DB::connection("pis")->table("tbl_entry_interview as entry")
            ->select("entry.id")
            ->leftJoin("tEmployee", "entry.empid", "=", "tEmployee.empid")
            ->whereRaw("DATEDIFF(MONTH, tEmployee.dHired, GETDATE()) >= 3")
            ->where("entry.empid", $empid)
            ->where("status", 0)
            ->first();

        $skiplvl = SkipLevelEvaluation::where("empid", $empid)->where("posted", 0)->orderByDesc("id")->first();
        $boxtool = BoxToolHead::leftJoin("temployee", "temployee.EmpID", "=", "tBoxToolHead.evaluee")->where("tBoxToolHead.evaluee", $empid)->where("status", 0)->orderByDesc("id")->first();
        $coe = Notification::where("EmpID", $empid)->where("transaction_type", 4)->where("status", 0)->count();

        $exit = EmployeeExit::where("done", 1)->where("forwardto", $empid)->count();
        $exitinterview = EmployeeExit::where("posted", 1)->where("done", 0)->where("empid", $empid)->orderByDesc("uid")->first();
        $leaverequest = LeaveEditRequest::select()
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tLBT_LeaveEditApproval.empid')
            ->leftJoin('hr_tbl_leavehist as leave_hist', function ($join) use ($currentYear) {
                $join->on('leave_hist.empid', '=', 'tLBT_LeaveEditApproval.empid')
                    ->where('leave_hist.nyear', '=', $currentYear);
            })
            ->where('tLBT_LeaveEditApproval.status', '=', 0)
            ->where('tLBT_LeaveEditApproval.forwarded_to', '=', $empid)
            ->count();
        $nonreportingemployee = NonReportingEmployees::select()
            ->leftJoin('tEmployee', 'tEmployee.EmpID', '=', 'tbl_non_reporting_employees.empid')
            ->where('status', 0)
            ->where('forwarded_to', $empid)
            ->orderBy('created_at', 'asc')
            ->count();

        if ($permanentrd) array_push($notification, $this->formatNotif($permanentrd, "permanentrd"));
        if ($skeletal) array_push($notification, $this->formatNotif($skeletal, "skeletal"));
        if ($staffsched) array_push($notification, $this->formatNotif($staffsched, "staffsched"));
        if ($susentry) array_push($notification, $this->formatNotif($susentry, "susentry"));
        if ($stafftosupeval) {
            array_push($notification, (object) ["count" => 1, "message" => "Staff to Supervisor Assessment", "type" => "stafftosupeval/" . $stafftosupeval->staff_to_sup_head_id . "/" . $empid]);
        }
        if ($trainingeval) {
            array_push($notification, (object) ["count" => 1, "message" => "Training Feedback Form", "type" => "trainingeval/" . $trainingeval->event_id . "/" . $empid]);
        }

        if ($event) {
            array_push($notification, (object) ["count" => 1, "message" => "Event Feedback Form", "type" => "event/" . $event->event_id . "/" . $empid]);
        }

        if ($entryinterview) {
            array_push($notification, (object) ["count" => 1, "message" => "Entry Interview", "type" => "entryinterview/" . $entryinterview->id . "/" . $empid]);
        }

        $cfdenrollment = Notification::where("EmpID", $empid)->where("transaction_type", 19)->where("status", 0)->count();
        if ($cfdenrollment > 0) array_push($notification, $this->formatNotif($cfdenrollment, "calamityenrollment"));

        if ($coe > 0) array_push($notification, $this->formatNotif($coe, "coe"));
        if ($exit > 0) array_push($notification, $this->formatNotif($exit, "exit"));
        if ($leaverequest > 0) array_push($notification, $this->formatNotif($leaverequest, "leaverequest"));
        if ($nonreportingemployee > 0) array_push($notification, $this->formatNotif($leaverequest, "nonreportingemployee"));
        if ($exitinterview)
            array_push($notification, (object) ["count" => 1, "message" => "Exit Interview", "type" => "exitinterview/" . $exitinterview->uid . "/" . $empid]);

        if ($boxtool) {
            array_push($notification, (object) ["count" => 1, "message" => "9 Box Tool Evaluation", "type" => "9box/" . $boxtool->id . "/" . $empid]);
        }

        if ($skiplvl) {
            array_push($notification, (object) ["count" => 1, "message" => "Skip Level Assessment", "type" => "skip/" . $skiplvl->skip_level_head_id . "/" . $empid]);
        }

        return $notification;
    }

    public function getRefinalizationAppoval($empid)
    {
        return DB::table("PIS.dbo.tbl_finalization_requests")
            ->where("status", 0)
            ->where("approver", $empid)
            ->count();
    }

    public function getEmployeeEvaluation($empid)
    {
        // tEvaluatorHead - Forwardto=empid and Posted==1 and Postdate <>''
        return DB::table('PIS.dbo.tEvaluatorhead')
            ->leftJoin("PIS.dbo.temployee", "temployee.empid", "=", "tEvaluatorhead.empid")
            ->where("tEvaluatorhead.Forwardto", $empid)
            ->where("tEvaluatorhead.Posted", 1)
            ->whereNot("tEvaluatorhead.Postdate", "")
            ->where("temployee.erem", "Active")
            ->count();
    }

    public function getORNotification($empid)
    {
        $or_initial = DB::table("TFINANCE.dbo.requests")->where("Status", 0)->whereIn("BrCode", function ($query) use ($empid) {
            $query->from("TFINANCE.dbo.tHOacct")
                ->select("brcode")
                ->where("empid", $empid);
        });
        $oredit = (clone $or_initial)->where("Type", "edit")->count();
        $orcancel = (clone $or_initial)->where("Type", "cancel")->count();

        if ($oredit > 0) {
            return (object) ["count" => $oredit, "message" => "Requests for Edit of Official Receipt", "type" => "orrequest"];
        }
        if ($orcancel > 0) {
            return (object) ["count" => $orcancel, "message" => "Requests for Cancel of Official Receipt", "type" => "orcancel"];
        }
    }

    public function getHelpDeskNotification($empid)
    {
        $hp = HelpDeskNotification::where("empId", $empid)->where("seen", 0)->get();
        $notification = [];

        if (count($hp) > 0) {
            foreach ($hp as $notif) {
                array_push($notification, (object) ["count" => 1, "message" => $notif->message]);
            }
        }
        return $notification;
    }

    public function getApprovalNofication($empid)
    {
        $notification = [];
        $cdr = CdrApproval::where("approverid", $empid)
            ->join('tLBT_CdrHist', 'tLBT_4ApprCdr.RecordNo', '=', 'tLBT_CdrHist.RecordNo')
            ->where(function ($query) {
                $query->whereNull("is_deleted")
                    ->orWhere("is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("Cancelled")
                    ->orWhere("Cancelled", 0);
            })->count();
        $late = LateConsiderationAprroval::where("approverid", $empid)
            ->join('tLBT_LateArrivalConsideration', 'tLBT_4ApprLateArrivalConsideration.RecordNo', '=', 'tLBT_LateArrivalConsideration.RecordNo')
            ->where(function ($query) {
                $query->whereNull("is_deleted")
                    ->orWhere("is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("Cancelled")
                    ->orWhere("Cancelled", 0);
            })->count();
        $lv = LeaveApproval::where("approverid", $empid)
            ->join('tLBT_LvHist', 'tLBT_4ApprLv.RecordNo', '=', 'tLBT_LvHist.RecordNo')
            ->where(function ($query) {
                $query->whereNull("is_deleted")
                    ->orWhere("is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("Cancelled")
                    ->orWhere("Cancelled", 0);
            })->count();
        $obl = OblApproval::where("approverid", $empid)->where("ForLunch", 1)
            ->join('tLBT_ObLunch', 'tLBT_4ApprOb.RecordNo', '=', 'tLBT_ObLunch.RecordNo')
            ->where(function ($query) {
                $query->whereNull("is_deleted")
                    ->orWhere("is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("Cancelled")
                    ->orWhere("Cancelled", 0);
            })->count();
        $obt = OblApproval::where("approverid", $empid)->where("ForLunch", 0)
            ->join('tLBT_ObHist', 'tLBT_4ApprOb.RecordNo', '=', 'tLBT_ObHist.RecordNo')
            ->where(function ($query) {
                $query->whereNull("is_deleted")
                    ->orWhere("is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("Cancelled")
                    ->orWhere("Cancelled", 0);
            })->count();
        $ot = OtApproval::where("approverid", $empid)
            ->join('tLBT_OtHist', 'tLBT_4ApprOt.RecordNo', '=', 'tLBT_OtHist.RecordNo')
            ->where(function ($query) {
                $query->whereNull("is_deleted")
                    ->orWhere("is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("Cancelled")
                    ->orWhere("Cancelled", 0);
            })->count();
        $ut = UtApproval::where("approverid", $empid)
            ->join('tLBT_UtHist', 'tLBT_4ApprUt.RecordNo', '=', 'tLBT_UtHist.RecordNo')
            ->where(function ($query) {
                $query->whereNull("is_deleted")
                    ->orWhere("is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("Cancelled")
                    ->orWhere("Cancelled", 0);
            })->count();
        $wfh = WfhApproval::where("approverid", $empid)
            ->join('tLBT_WfhHist', 'tLBT_4ApprWfh.RecordNo', '=', 'tLBT_WfhHist.RecordNo')
            ->where(function ($query) {
                $query->whereNull("is_deleted")
                    ->orWhere("is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("Cancelled")
                    ->orWhere("Cancelled", 0);
            })->count();
        // $adj = AdjustmentApproval::where("approverid", $empid)->count();
        // $payroll = AdjustmentDetails::where("Approver", $empid)->count();
        $total = intval($cdr) + intval($lv) + intval($obt) + intval($obl) + intval($ot) + intval($ut) + intval($wfh) + intval($ut) + intval($wfh);

        if ($cdr > 0) {
            array_push($notification, (object) ["count" => $cdr, "message" => "Change Rest Day Approval", "type" => "Lvobotwfh/crd"]);
        }

        if ($late > 0) {
            array_push($notification, (object) ["count" => $late, "message" => "Late Arrival Consideration Approval", "type" => "Lvobotwfh/late"]);
        }

        if ($lv > 0) {
            array_push($notification, (object) ["count" => $lv, "message" => "Leave Application Approval", "type" => "Lvobotwfh/lv"]);
        }

        if ($obt > 0) {
            array_push($notification,  (object) ["count" => $obt, "message" => "OBT Application Approval", "type" => "Lvobotwfh/obt"]);
        }

        if ($obl > 0) {
            array_push($notification,  (object) ["count" => $obl, "message" => "OBL Application Approval", "type" => "Lvobotwfh/obl"]);
        }

        if ($ot > 0) {
            array_push($notification,  (object) ["count" => $ot, "message" => "Overtime Application Approval", "type" => "Lvobotwfh/ot"]);
        }

        if ($ut > 0) {
            array_push($notification,  (object) ["count" => $ut, "message" => "Undertime Application Approval", "type" => "Lvobotwfh/ut"]);
        }

        if ($wfh > 0) {
            array_push($notification,  (object) ["count" => $wfh, "message" => "Work from Home Application Approval", "type" => "Lvobotwfh/wfh"]);
        }

        // if ($adj > 0) {
        //     array_push($notification,  (object) ["count" => $adj, "message" => "Time Adjusment Approval", "type" => "Lvobotwfh/timeadj"]);
        // }

        // if ($payroll > 0) {
        //     array_push($notification,  (object) ["count" => $payroll, "message" => "Payroll Approval", "type" => "Lvobotwfh/payroll"]);
        // }

        return (object) ["count" => $total, "info" => $notification];
    }
}
