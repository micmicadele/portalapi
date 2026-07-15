<?php

namespace App\Services;

use App\Http\Controllers\ApproverController;
use App\Models\CdrApproval;
use App\Models\CrdApplication;
use App\Models\CrdStatus;
use App\Models\DateAdjustment;
use App\Models\Employee;
use App\Models\FieldWork;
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
use App\Models\UtApplication;
use App\Models\UtApproval;
use App\Models\UtStatus;
use App\Models\WfhApplication;
use App\Models\WfhApproval;
use App\Models\WfhStatus;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AutoForward
{
    public function updateNextApprover($obj)
    {
        $today = Carbon::now();
        ["table" => $table, "record" => $record, "approver" => $approver] = $obj;
        DB::connection("pis")->table($table)->where("RecordNo", $record->RecordNo)->where("EmpId", $record->EmpId)->update([
            $obj["approved"] => $record->ApproverID,
            "Remarks" => "Auto-Forwarded on " . Carbon::parse($today)->format("M d Y h:ia"),
            "forwardto" => $approver
        ]);
    }

    public function updateLeave()
    {
        try {
            $now = Carbon::now();
            $filedlv = LeaveApplication::selectRaw("tLBT_lvhist.*, tLBT_4ApprLv.ApproverID")
                ->join("tLBT_4ApprLv", "tLBT_lvhist.RecordNo", "=", "tLBT_4ApprLv.RecordNo")
                ->join("temployee", "tLBT_4ApprLv.ApproverID", "=", "temployee.EmpId")
                ->where("temployee.EmpID", 5)
                ->where("tLBT_lvhist.is_deleted", 0)
                ->where("tLBT_lvhist.Cancelled", 0)
                ->where("tLBT_lvhist.FinalStatus", 0)
                ->whereDate("tLBT_lvhist.DateFiled", "<=", Carbon::now()->subDays(3))
                ->get();

            $approver = new ApproverController();
            if (count($filedlv) > 0) {
                foreach ($filedlv as $lv) {
                    $NextApprover = $approver->getNextApprover($lv->ApproverID, $lv->EmpId);
                    $employee = $approver->getFinalApprover($lv->EmpId);

                    if ($NextApprover != 0  && $NextApprover != null) {
                        if ($lv->Approved1 == 0) {
                            $this->updateNextApprover(["record" => $lv, "table" => "tLBT_LvHist", "approved" => "Approved1", "approver" => $NextApprover]);
                        } else if ($lv->Approved2 == 0) {
                            $this->updateNextApprover(["record" => $lv, "table" => "tLBT_LvHist", "approved" => "Approved2", "approver" => $NextApprover]);
                        } else if ($lv->Approved3 == 0) {
                            $this->updateNextApprover(["record" => $lv, "table" => "tLBT_LvHist", "approved" => "Approved3", "approver" => $NextApprover]);
                        } else if ($lv->Approved4 == 0) {
                            $this->updateNextApprover(["record" => $lv, "table" => "tLBT_LvHist", "approved" => "Approved4", "approver" => $NextApprover]);
                        } else {
                            if ($lv->ApproverID != $employee->FinalApprover) {
                                LeaveApplication::where("RecordNo", $lv["RecordNo"])->update([
                                    "forwardto" => $NextApprover
                                ]);
                            }
                        }

                        LeaveApplication::where("EmpId", $lv->EmpId)->where("RecordNo", $lv->RecordNo)->update([
                            "LastApprover" => "Auto-Forwarded on " . Carbon::parse($now)->format("M d Y h:ia"),
                        ]);

                        LeaveApproval::where("RecordNo", $lv->RecordNo)->update(["ApproverId" => $NextApprover, "DateForwarded" => Carbon::parse($now)->format("Y-m-d h:i:s")]);
                    }

                    if ($lv->ApproverID == $employee->FinalApprover) {
                        $excess = 0;
                        if (trim($lv->LeaveType) == "VL" || trim($lv->LeaveType) == "EL") {
                            $mgt = LvMgt::where("empid", $lv->EmpId)->whereRaw("(LEFT(lvtype,9)='EMERGENCY' OR (LEFT(lvtype,8)='VACATION'  AND filedate>dfrom))")->get();
                            $excess = count($mgt) > 5 ? 1 : 0;
                            if ($lv->ApproverNote != "YES") {
                                ScheduledVL::where("EmpId", $lv->EmpId)->where("SchedDate", $lv->OrigSched)->where("NewSched", $lv->StartDate)->update([
                                    "LvUsed" => DB::raw("Disapproved"),
                                    "Disapproved" => 0
                                ]);
                            }
                        }

                        LeaveApplication::where("EmpId", $lv->EmpId)->where("RecordNo", $lv->RecordNo)->update([
                            "Approved5" => $lv->ApproverID,
                            "FinalStatus" => 1,
                            "LastApprover" => "Auto-Forwarded on " . Carbon::parse($now)->format("M d Y g:ia"),
                            "forwardto" => 0
                        ]);


                        if (trim($lv->LeaveType) == "EL") {
                            $paytype = $excess == 1 ? "No" : "Yes";
                            $status = $excess == 1 ? 1 : 0;

                            LvMgt::insert([
                                "EmpId" => $lv->EmpId,
                                "LvType" => $approver->leaves($lv->LeaveType),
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
                                "referenceno" => $lv->RecordNo
                            ]);
                        } else {
                            if (trim($lv->LeaveType) == "VL") {
                                $paytype = Carbon::parse($lv->StartDate)->gte($lv->DateFiled) ? "No" : "Yes";
                                $status = Carbon::parse($lv->StartDate)->gte($lv->DateFiled) ? 1 : 0;
                            }

                            if (trim($lv->LeaveType) != "FL") {
                                LvMgt::insert([
                                    "EmpId" => $lv->EmpId,
                                    "LvType" => $approver->leaves(($lv->LeaveType)),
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
                                    "referenceno" => $lv->RecordNo
                                ]);
                            } else {
                                $lvhist = LeaveApplication::select("RecordNo", "DateFiled", "LeaveType", "StartDate", "EndDate", "NoOfDays", "Reason")
                                    ->where("EmpId", $lv->EmpId)
                                    ->where("StartDate", $lv->StartDate)
                                    ->where("EndDate", $lv->EndDate)
                                    ->first();

                                DateAdjustment::insert([
                                    "empid" => $lv->EmpId,
                                    "dateModified" => Carbon::parse($lvhist->StartDate)->format("m/d/Y"),
                                    "remarks" => Carbon::parse($lvhist->StartDate)->format("md") . '' . $lvhist->RecordNo . '' . $lvhist->NoOfDays . '' . Carbon::parse($lvhist->EndDate)->format("md") . '' . $lvhist->LeaveType . '-' . $lvhist->Reason . '-' . Carbon::parse($lvhist->StartDate)->format("m/d/Y") . '-' . Carbon::parse($lvhist->EndDate)->format("m/d/Y"),
                                    "posted" => 1,
                                    "trdate" => Carbon::parse($lvhist->DateFiled)->format("m/d/Y")
                                ]);
                            }
                            LeaveApproval::where("RecordNo", $lv->RecordNo)->delete();
                        }
                    }

                    LeaveStatus::where("RecordNo", $lv->RecordNo)->delete();
                    LeaveStatus::insert([
                        'EmpId' => $lv->EmpId,
                        'RecordNo' => $lv->RecordNo,
                        'Remarks' => trim($lv->LeaveType) . " Auto-Forwarded",
                    ]);
                }
            }
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function updateOBT()
    {
        try {
            $now = Carbon::now();
            $filedobt = ObApplication::selectRaw("tLBT_ObHist.*, tLBT_4apprOb.ApproverId")
                ->join("tLBT_4ApprOb", "tLBT_ObHist.RecordNo", "=", "tLBT_4ApprOb.RecordNo")
                ->join("temployee", "tLBT_4ApprOb.ApproverId", "=", "temployee.EmpId")
                ->where("temployee.empid", 5)
                ->where("tLBT_ObHist.is_deleted", 0)
                ->where("tLBT_ObHist.Cancelled", 0)
                ->where("tLBT_ObHist.FinalStatus", 0)
                ->whereDate("tLBT_ObHist.DateFiled", "<=", Carbon::now()->subDays(3))
                ->get();

            $approver = new ApproverController();

            if (count($filedobt) > 0) {
                foreach ($filedobt as $obt) {
                    $NextApprover = $approver->getNextApprover($obt->ApproverId, $obt->EmpId);
                    $employee = $approver->getFinalApprover($obt->EmpId);

                    $ActNoDays = $obt->ActNoDays <= 0 ? $obt->EstNoDays : $obt->ActNoDays;

                    if ($NextApprover != 0  && $NextApprover != null) {
                        OblApproval::where("RecordNo", $obt->RecordNo)->update(["ApproverId" => $NextApprover, "DateForwarded" => Carbon::parse($now)->format("Y-m-d h:i:s")]);

                        if ($obt->Approved1 == 0) {
                            $this->updateNextApprover(["approver" => $NextApprover, "table" => "tLBT_OBHist", "approved" => "Approved1", "record" => $obt]);
                        } else if ($obt->Approved2 == 0) {
                            $this->updateNextApprover(["approver" => $NextApprover, "table" => "tLBT_OBHist", "approved" => "Approved2", "record" => $obt]);
                        } else if ($obt->Approved3 == 0) {
                            $this->updateNextApprover(["approver" => $NextApprover, "table" => "tLBT_OBHist", "approved" => "Approved3", "record" => $obt]);
                        } else if ($obt->Approved4 == 0) {
                            $this->updateNextApprover(["approver" => $NextApprover, "table" => "tLBT_OBHist", "approved" => "Approved4", "record" => $obt]);
                        } else {
                            $this->updateNextApprover(["approver" => $NextApprover, "table" => "tLBT_OBHist", "approved" => "Approved5", "record" => $obt]);
                        }
                    }


                    if ($obt->ApproverId == $employee->FinalApprover) {
                        ObApplication::where("RecordNo", $obt->RecordNo)->where("EmpId", $obt->EmpId)->update([
                            "Approved5" => $obt->ApproverId,
                            "FinalStatus" => 1,
                            "Remarks" => "Auto-Forwarded on " . Carbon::parse($now)->format("M d Y g:ia"),
                            "forwardto" => 0
                        ]);
                        OblApproval::where("RecordNo", $obt->RecordNo)->where("ForLunch", 0)->delete();

                        $lvl = Employee::where("empid", $obt->ApproverId)->first();
                        $today = Carbon::parse($now)->format("Y-m-d H:i");
                        if ($lvl->LevelID <= 2) {
                            if ($obt->EstNoDays == 1) {
                                $execArvDate = Carbon::parse($obt->DepDate)->format("Y-m-d");
                            } else if ($obt->EstNoDays >= 2) {
                                $execArvDate = Carbon::parse($obt->DepDate)->addDays(intval($obt->EstNoDays) - 1)->format("Y-m-d");
                            } else {
                                $execArvDate = $today;
                            }
                        } else {
                            $execArvDate = $today;
                        }

                        FieldWork::insert([
                            "EmpId" => $obt->EmpId,
                            "OrigLoc" => $obt->Origin,
                            "DestLoc" => $obt->Destination,
                            "dFrom" => $obt->DepDate,
                            "bDepTime" => $obt->DepDate,
                            "EstNumDays" => $obt->EstNoDays,
                            "Description" => $obt->Purpose,
                            "FileDate" => $obt->DateFiled,
                            "HROStatus" => "Approved",
                            "ActNumDaysDuty" => $ActNoDays,
                            "ActNumDaysAll" => $ActNoDays,
                            "dDepDate" => $obt->DepDate,
                            "dDepTime" => $obt->DepDate,
                            "dArvDate" => $obt->ArvDate,
                            "dArvTime" => $obt->ArvDate,
                            "ConPer" => str_replace("/", "|", $obt->ContactName),
                            "Done" => 0,
                            "ExecArvDate" => $execArvDate,
                            "ReferenceNo" => $obt->RecordNo
                        ]);

                        FieldWork::where("ArvDateEdit", "1900-01-01 00:00:00.000")->update(["ArvDateEdit" => null]);
                        FieldWork::where("dArvDate", "1900-01-01 00:00:00.000")->where("dArvTime", "1900-01-01 00:00:00.000")->update(["dArvDate" => null, "dArvTime" => null]);
                    }

                    OBStatus::where("RecordNo", $obt->RecordNo)->where("ForLunch", 0)->delete();

                    OBStatus::insert([
                        'EmpId' => $obt->EmpId,
                        'RecordNo' => $obt->RecordNo,
                        'Remarks' => "OB Auto-Forwarded",
                    ]);
                }
            }
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function updateOBL()
    {
        try {
            $now = Carbon::now();
            $filedobl = OblApplication::selectRaw("tLBT_ObLunch.*, tLBT_4apprOb.ApproverId")
                ->join("tLBT_4ApprOb", "tLBT_ObLunch.RecordNo", "=", "tLBT_4ApprOb.RecordNo")
                ->join("temployee", "tLBT_4ApprOb.ApproverId", "=", "temployee.EmpId")
                ->where("temployee.EmpID", 5)
                ->where("tLBT_ObLunch.is_deleted", 0)
                ->where("tLBT_ObLunch.Cancelled", 0)
                ->where("tLBT_ObLunch.FinalStatus", 0)
                ->whereDate("tLBT_ObLunch.DateFiled", "<=", Carbon::now()->subDays(3))
                ->get();

            if (count($filedobl) > 0) {
                foreach ($filedobl as $obl) {
                    if ($obl->Approved1 == 0) {
                        ObApplication::where("RecordNo", $obl->RecordNo)->where("EmpId", $obl->EmpID)->update([
                            "Approved1" => $obl->ApproverId,
                            "Remarks" => "Auto-Forwarded on " . Carbon::parse($now)->format("M d Y g:ia")
                        ]);
                    } else if ($obl->Approved2 == 0) {
                        ObApplication::where("RecordNo", $obl->RecordNo)->where("EmpId", $obl->EmpID)->update([
                            "Approved1" => $obl->ApproverId,
                            "Remarks" => "Auto-Forwarded on " . Carbon::parse($now)->format("M d Y g:ia")
                        ]);
                    }

                    OblApproval::where("RecordNo", $obl->RecordNo)->where("ForLunch", 1)->delete();
                    ObApplication::where("RecordNo", $obl->RecordNo)->where("EmpId", $obl->EmpID)->update([
                        "Approved3" => $obl->ApproverId,
                        "FinalStatus" => 1,
                        "Remarks" => "Auto-Forwarded on " . Carbon::parse($now)->format("M d Y g:ia")
                    ]);

                    OBStatus::where("RecordNo", $obl->RecordNo)->where("ForLunch", 1)->delete();

                    OBStatus::insert([
                        'EmpId' => $obl->EmpID,
                        'RecordNo' => $obl->RecordNo,
                        'Remarks' => "OB Auto-Forwarded",
                        "ForLunch" => 1
                    ]);
                }
            }
        } catch (\Exception $e) {
            throw $e;
        }
    }


    public function updateCRD()
    {
        try {
            $now = Carbon::now();
            $filedcrd = CrdApplication::selectRaw("tLBT_CdrHist.*, tLBT_4ApprCdr.ApproverId")
                ->join("tLBT_4ApprCdr", "tLBT_CdrHist.RecordNo", "=", "tLBT_4ApprCdr.RecordNo")
                ->join("temployee", "tLBT_4ApprCdr.ApproverId", "=", "temployee.EmpId")
                ->where("temployee.EmpID", 5)
                ->where("tLBT_CdrHist.is_deleted", 0)
                ->where("tLBT_CdrHist.Cancelled", 0)
                ->where("tLBT_CdrHist.FinalStatus", 0)
                ->whereDate("tLBT_CdrHist.DateFiled", "<=", Carbon::now()->subDays(3))
                ->get();

            $approver = new ApproverController();

            if (count($filedcrd) > 0) {
                foreach ($filedcrd as $crd) {
                    $NextApprover = $approver->getNextApprover($crd->ApproverId, $crd->EmpId);
                    $employee = $approver->getFinalApprover($crd->EmpId);

                    if ($NextApprover != 0 && $NextApprover != null) {
                        if ($crd->Approved1 == 0) {
                            $this->updateNextApprover(["record" => $crd, "table" => "tLBT_CdrHist", "approved" => "Approved1", "approver" => $NextApprover]);
                        } else if ($crd->Approved2 == 0) {
                            $this->updateNextApprover(["record" => $crd, "table" => "tLBT_CdrHist", "approved" => "Approved2", "approver" => $NextApprover]);
                        } else if ($crd->Approved3 == 0) {
                            $this->updateNextApprover(["record" => $crd, "table" => "tLBT_CdrHist", "approved" => "Approved3", "approver" => $NextApprover]);
                        } else if ($crd->Approved4 == 0) {
                            $this->updateNextApprover(["record" => $crd, "table" => "tLBT_CdrHist", "approved" => "Approved4", "approver" => $NextApprover]);
                        } else {
                            CrdApplication::where("RecordNo", $crd["RecordNo"])->update([
                                "forwardto" => 0,
                            ]);
                        }

                        LeaveApproval::where("RecordNo", $crd->RecordNo)->update(["ApproverId" => $NextApprover, "DateForwarded" => Carbon::parse($now)->format("Y-m-d h:i:s")]);
                    }

                    if ($employee->FinalApprover == $crd->ApproverId) {
                        CrdApplication::where("RecordNo", $crd->RecordNo)->where("EmpId", $crd->EmpId)->update([
                            "Approved5" => $crd->ApproverId,
                            "FinalStatus" => 1,
                            "Remarks" => "Auto-Forwarded on " . Carbon::parse($now)->format("M d Y h:ia"),
                            "forwardto" => 0
                        ]);

                        $approver->updateDtr($crd->EmpId, $crd->date1, $crd->timeid1);
                        $approver->updateDtr($crd->EmpId, $crd->date2, $crd->timeid2);

                        CdrApproval::where("RecordNo", $crd->RecordNo)->delete();
                    }

                    CrdStatus::where("RecordNo", $crd->RecordNo)->delete();

                    CrdStatus::insert([
                        'EmpId' => $crd->EmpId,
                        'RecordNo' => $crd->RecordNo,
                        'Remarks' => "CRD Auto-Forwarded"
                    ]);
                }
            }
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function updateOT()
    {
        try {
            $now = Carbon::now();
            $filedot = OtApplication::selectRaw("tLBT_OtHist.*, tLBT_4apprOt.ApproverId")
                ->join("tLBT_4ApprOt", "tLBT_OtHist.RecordNo", "=", "tLBT_4ApprOt.RecordNo")
                ->join("temployee", "tLBT_4ApprOt.ApproverId", "=", "temployee.EmpId")
                ->where("temployee.EmpID", 5)
                ->where("tLBT_OtHist.is_deleted", 0)
                ->where("tLBT_OtHist.Cancelled", 0)
                ->where("tLBT_OtHist.FinalStatus", 0)
                ->whereDate("tLBT_OtHist.DateFiled", "<=", Carbon::now()->subDays(3))
                ->get();

            $approver = new ApproverController();

            if (count($filedot) > 0) {
                foreach ($filedot as $ot) {
                    $NextApprover = $approver->getNextApprover($ot->ApproverId, $ot->EmpId);
                    $employee = $approver->getFinalApprover($ot->EmpId);

                    if ($NextApprover != 0  && $NextApprover != null) {
                        OtApproval::where("RecordNo", $ot->RecordNo)->update(["ApproverId" => $NextApprover, "DateForwarded" => Carbon::parse($now)->format("Y-m-d h:i:s")]);

                        if ($ot->Approved1 == 0) {
                            $this->updateNextApprover(["record" => $ot, "table" => "tLBT_OtHist", "approved" => "Approved1", "approver" => $NextApprover]);
                        } else if ($ot->Approved2 == 0) {
                            $this->updateNextApprover(["record" => $ot, "table" => "tLBT_OtHist", "approved" => "Approved2", "approver" => $NextApprover]);
                        } else if ($ot->Approved3 == 0) {
                            $this->updateNextApprover(["record" => $ot, "table" => "tLBT_OtHist", "approved" => "Approved3", "approver" => $NextApprover]);
                        } else if ($ot->Approved4 == 0) {
                            $this->updateNextApprover(["record" => $ot, "table" => "tLBT_OtHist", "approved" => "Approved4", "approver" => $NextApprover]);
                        }
                    }

                    if ($employee->FinalApprover == $ot->ApproverId) {
                        OtApplication::where("RecordNo", $ot->RecordNo)->where("EmpId", $ot->EmpId)->update([
                            "Approved5" => $ot->ApproverId,
                            "FinalStatus" => 1,
                            "Remarks" => "Auto-Forwarded on " . Carbon::parse($now)->format("M d Y h:ia"),
                            "forwardto" => 0
                        ]);

                        OverTime::insert([
                            'EmpId' => $ot->EmpId,
                            'FylDate' => $ot->DateFiled,
                            'OvDate' => $ot->OtDate,
                            'tFrom' => Carbon::parse($ot->StartTime)->format("m/d/Y H:i"),
                            'tTo' => Carbon::parse($ot->EndTime)->format("m/d/Y H:i"),
                            'OvPurpose'  => $ot->Purpose,
                            'OvStatus' => "Approved",
                            'HROStatus' => "Approved",
                            'Done' => 0,
                            'trdate' => $ot->trdate,
                            "referenceno" => $ot->RecordNo
                        ]);
                        OtApproval::where("RecordNo", $ot->RecordNo)->delete();
                    }


                    OtStatus::where("RecordNo", $ot->RecordNo)->delete();

                    OtStatus::insert([
                        'EmpId' => $ot->EmpId,
                        'RecordNo' => $ot->RecordNo,
                        'Remarks' => "OT Auto Forwarded"
                    ]);
                }
            }
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function updateUT()
    {
        try {
            $now = Carbon::now();
            $filedut = UtApplication::selectRaw("tLBT_UtHist.*, tLBT_4apprUt.ApproverId")
                ->join("tLBT_4ApprUt", "tLBT_UtHist.RecordNo", "=", "tLBT_4ApprUt.RecordNo")
                ->join("temployee", "tLBT_4ApprUt.ApproverId", "=", "temployee.EmpId")
                ->where("temployee.EmpID", 5)
                ->where("tLBT_UtHist.is_deleted", 0)
                ->where("tLBT_UtHist.Cancelled", 0)
                ->where("tLBT_UtHist.FinalStatus", 0)
                ->whereDate("tLBT_UtHist.DateFiled", "<=", Carbon::now()->subDays(3))
                ->get();

            $approver = new ApproverController();

            if (count($filedut) > 0) {
                foreach ($filedut as $ut) {
                    $NextApprover = $approver->getNextApprover($ut->ApproverId, $ut->EmpId);
                    $employee = $approver->getFinalApprover($ut->EmpId);

                    if ($NextApprover != 0  && $NextApprover != null) {
                        UtApproval::where("RecordNo", $ut->RecordNo)->update(["ApproverId" => $NextApprover, "DateForwarded" => Carbon::parse($now)->format("Y-m-d h:i:s")]);
                        if ($ut->Approved1 == 0) {
                            $this->updateNextApprover(["record" => $ut, "table" => "tLBT_UtHist", "approved" => "Approved1", "approver" => $NextApprover]);
                        } else if ($ut->Approved2 == 0) {
                            $this->updateNextApprover(["record" => $ut, "table" => "tLBT_UtHist", "approved" => "Approved2", "approver" => $NextApprover]);
                        } else if ($ut->Approved3 == 0) {
                            $this->updateNextApprover(["record" => $ut, "table" => "tLBT_UtHist", "approved" => "Approved3", "approver" => $NextApprover]);
                        } else if ($ut->Approved4 == 0) {
                            $this->updateNextApprover(["record" => $ut, "table" => "tLBT_UtHist", "approved" => "Approved4", "approver" => $NextApprover]);
                        }
                    }

                    if ($ut->ApproverId == $employee->FinalApprover) {
                        UtApplication::where("RecordNo", $ut->RecordNo)->where("EmpId", $ut->EmpId)->update([
                            "Approved5" => $ut->ApproverId,
                            "FinalStatus" => 1,
                            "Remarks" => "Auto-Forwarded on " . Carbon::parse($now)->format("M d Y h:ia"),
                            "forwardto" => 0
                        ]);
                        UtApproval::where("RecordNo", $ut->RecordNo)->delete();
                    }

                    UtStatus::where("RecordNo", $ut->RecordNo)->delete();

                    UtStatus::insert([
                        'EmpId' => $ut->EmpId,
                        'RecordNo' => $ut->RecordNo,
                        'Remarks' => "UT Auto Forwarded"
                    ]);
                }
            }
        } catch (\Exception $e) {
            throw $e;
        }
    }

    public function updateWFH()
    {
        try {
            $now = Carbon::now();
            $filedwfh = WfhApplication::selectRaw("tLBT_WfhHist.*, tLBT_4apprWfh.ApproverId")
                ->join("tLBT_4ApprWfh", "tLBT_WfhHist.RecordNo", "=", "tLBT_4ApprWfh.RecordNo")
                ->join("temployee", "tLBT_4ApprWfh.ApproverId", "=", "temployee.EmpId")
                ->where("temployee.EmpID", 5)
                ->where("tLBT_WfhHist.is_deleted", 0)
                ->where("tLBT_WfhHist.Cancelled", 0)
                ->where("tLBT_WfhHist.FinalStatus", 0)
                ->whereDate("tLBT_WfhHist.DateFiled", "<=", Carbon::now()->subDays(3))
                ->get();

            $approver = new ApproverController();

            if (count($filedwfh) > 0) {
                foreach ($filedwfh as $wfh) {
                    $NextApprover = $approver->getNextApprover($wfh->ApproverId, $wfh->EmpId);
                    $employee = $approver->getFinalApprover($wfh->EmpId);

                    if ($NextApprover != 0  && $NextApprover != null) {
                        WfhApproval::where("EmpId", $wfh->EmpId)->where("RecordNo", $wfh->RecordNo)->update([
                            "ApproverId" => $NextApprover,
                            "DateForwarded" => Carbon::parse($now)->format("Y-m-d h:i:s")
                        ]);
                        if ($wfh->Approved1 == 0) {
                            $this->updateNextApprover(["record" => $wfh, "table" => "tLBT_WfhHist", "approved" => "Approved1", "approver" => $NextApprover]);
                        } else if ($wfh->Approved2 == 0) {
                            $this->updateNextApprover(["record" => $wfh, "table" => "tLBT_WfhHist", "approved" => "Approved2", "approver" => $NextApprover]);
                        } else if ($wfh->Approved3 == 0) {
                            $this->updateNextApprover(["record" => $wfh, "table" => "tLBT_WfhHist", "approved" => "Approved3", "approver" => $NextApprover]);
                        } else if ($wfh->Approved4 == 0) {
                            $this->updateNextApprover(["record" => $wfh, "table" => "tLBT_WfhHist", "approved" => "Approved4", "approver" => $NextApprover]);
                        }
                    }

                    if ($employee->FinalApprover == $wfh->ApproverId) {
                        WfhApplication::where("RecordNo", $wfh->RecordNo)->where("EmpId", $wfh->EmpId)->update([
                            "Approved5" => $wfh->ApproverId,
                            "FinalStatus" => 1,
                            "Remarks" => "Auto-Forwarded on " . Carbon::parse($now)->format("M d Y h:ia"),
                            "forwardto" => 0
                        ]);
                        WfhApproval::where("RecordNo", $wfh->RecordNo)->delete();
                    }

                    WfhStatus::where("RecordNo", $wfh->RecordNo)->delete();
                    WfhStatus::insert([
                        "EmpId" => $wfh->EmpId,
                        "RecordNo" => $wfh->RecordNo,
                        'Remarks' => "WFH Auto Forwarded"
                    ]);
                }
            }
        } catch (\Exception $e) {
            throw $e;
        }
    }
}
