<?php

namespace App\Http\Controllers;

use App\Events\Notification\NotificationEvent;
use App\Models\ObApplication;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\EmployeeController;
use App\Models\FieldWork;
use App\Models\LBTUsers;
use App\Models\OblApproval;
use Carbon\Carbon;
use Exception;

class ObApplicationController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
        $request->validate([
            'EmpId' => 'required',
            'DateFiled' => 'required',
            'Origin' => 'required',
            'Destination' => 'required',
            'DepDate' => 'required',
            'EstNoDays' => 'required',
            'ActNoDays' => 'required',
            'Purpose' => 'required',
            'ContactName' => 'required',
            'Approvedby' => 'required',
            'Notedby' => 'required',
            'forwardto' => 'required'
        ]);

        // Checking uli sa api side para di mag duplicate
        $check = json_decode($this->isObExists($request)->getContent(), true);
        if ($check["isFiled"] == 1) return response($response = [
            'message' => $check["message"],
            'status' => 400,
        ], 400);

        $created = ObApplication::create($request->all());

        if ($created) {
            $dataForApproval = [
                'EmpId' => $request->EmpId,
                'ApproverId' => $request->forwardto,
                'RecordNo' => $created->RecordNo,
                'cStatus' => 'PENDING',
                'ForLunch' => 0,
                'ApprLevel' => 1,
                'DateForwarded' => $request->DateFiled
            ];
            $approvalCreated = OblApproval::insert($dataForApproval);
            if ($approvalCreated) {
                $response = [
                    'message' => 'OB Application Successfully Saved.',
                    'status' => 201,
                    'recordno' => $created->RecordNo
                ];

                event(new NotificationEvent(
                    (object) array_merge(
                        $request->all(),
                        ['type' => 'lvobotwfh/obl']
                    )
                ));
                return response($response, 201);
            } else {
                $response = [
                    'message' => 'Something went wrong',
                    'status' => 404
                ];
                return response($response, 404);
            }
        } else {
            return response($created->error(), 400);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\ObApplication  $obApplication
     * @return \Illuminate\Http\Response
     */
    public function show(ObApplication $obApplication)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\ObApplication  $obApplication
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, ObApplication $obApplication)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\ObApplication  $obApplication
     * @return \Illuminate\Http\Response
     */
    public function destroy(ObApplication $obApplication)
    {
        //
    }

    public function isObExists(Request $request)
    {
        $isFiled = ObApplication::whereDate('DepDate', $request->DepDate)
            ->where("FinalStatus", "<", 2)
            ->where(function ($query) {
                $query->whereNull("is_deleted")
                    ->orWhere("is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("Cancelled")
                    ->orWhere("Cancelled", 0);
            })
            ->where('EmpId', $request->EmpId)
            ->first();

        if ($isFiled) {
            $response = [
                'message' => 'Ob Application already filed on this date',
                'data' => $isFiled,
                'isFiled' => 1,
                'status' => 200
            ];

            return response($response, 200);
        } else {
            $response = [
                'message' => 'Ob Application not yet filed on this date',
                'isFiled' => 0,
                'data' => $isFiled,
                'status' => 200
            ];

            return response($response, 200);
        }
    }

    public function printObt($empid, $recno)
    {
        $employee = new EmployeeController;
        $obl = ObApplication::selectRaw("RTRIM(temployee.wname) as Wname, RTRIM(Positn) as Position,  RTRIM(temployee.Department) as Department, RTRIM(temployee.Division) as Division, RTRIM(lbbranch.BrLoc) as BrLoc, RTRIM(lbbranch.BrAddress) as BrAddress, tLBT_ObHist.*")
            ->join("temployee", "temployee.empid", "=", "tLBT_ObHist.EmpID")
            ->join("lbbranch", "lbbranch.brloc", "=", "temployee.division")
            ->where("tLBT_ObHist.EmpID", $empid)
            ->where("tLBT_ObHist.RecordNo", $recno)
            ->orderByDesc("DateFiled")
            ->first();

        if (is_null($obl->Approvedby) || $obl->Approvedby == "") {
            $approved = $employee->getEmployeeInfo(5);
        } else {
            $approved = $employee->getEmployeeInfo($obl->Approvedby);
        }

        if (is_null($obl->Notedby) || $obl->Notedby == "") {
            $user = DB::table("pis.dbo.tLBT_users")->select("manager")->where("EmpId", $empid)->first();
            $noted = $employee->getEmployeeInfo($user->manager);
        } else {
            $noted = $employee->getEmployeeInfo($obl->Notedby);
        }

        $obl->Apprvby = $approved->Wname;
        $obl->Apprvpos = $approved->Positn;
        $obl->Noteby = $noted->Wname;
        $obl->Notepos = $noted->Positn;

        $header = (object) ["title" => "Official Business Trip", "BrName" => $obl->BrLoc, "BrAddress" => $obl->BrAddress];
        return Pdf::loadView("forms.OBTForm", ["obl" => $obl, "header" => $header])->setPaper("letter", "portrait")->stream("OBPrint.pdf");
    }

    public function postForApproval(Request $request)
    {
        $empController = new EmployeeController();

        $request->validate([
            'data' => 'required',
            'approver_id' => 'required'
        ]);

        $approver_id = $request->approver_id;

        foreach ($request->data as $row) {
            $row = json_decode($row);
            $obApplication = ObApplication::find($row->recordNo);
            $approver = LBTUsers::where('EmpId', $obApplication->EmpId)->first();
            $recordNo = $row->recordNo;
            $emp_id = $obApplication->EmpId;
            $approverStage = '';
            $approverDate = '';

            if ($approver->Supervisor == $approver_id) {
                $approverStage = 'Approved1';
                $approverDate = 'appr1date';
            } else if ($approver->Manager == $approver_id) {
                $approverStage = 'Approved2';
                $approverDate = 'appr2date';
            } else if ($approver->Executive1 == $approver_id) {
                $approverStage = 'Approved3';
                $approverDate = 'appr3date';
            } else if ($approver->Executive2 == $approver_id) {
                $approverStage = 'Approved4';
                $approverDate = 'appr4date';
            } else if ($approver->Executive3 == $approver_id) {
                $approverStage = 'Approved5';
                $approverDate = 'appr5date';
            }

            $data = '';
            if ($row->status == 'pending') {
                $dataFor4App = [
                    'cStatus' => 'PENDING',
                    'DateForwarded' => date('Y/m/d'),
                ];
                OblApproval::where('RecordNo', $recordNo)->update($dataFor4App);
                $response = [
                    'message' => 'Approval Successfully Saved',
                    'status' => 201
                ];
                return response($response, 201);
            } else if ($row->status == 'approve') {
                if ($empController->checkIsLastApprover($emp_id, $approver_id)) {
                    $data = [
                        $approverStage => $approver_id,
                        'forwardto' => 0,
                        'FinalStatus' => 1,
                        'Remarks' => $empController->approverRemarks(1, $approver_id)
                    ];
                    OblApproval::where('RecordNo', $recordNo)->delete();
                } else {
                    $data = [
                        $approverStage => $approver_id,
                        'forwardto' => $empController->getNextApprover($emp_id, $approver_id)
                    ];

                    $dataFor4App = [
                        'cStatus' => 'PENDING',
                        'ApproverID' => $empController->getNextApprover($emp_id, $approver_id),
                        'DateForwarded' => date('Y/m/d'),
                    ];

                    OblApproval::where('RecordNo', $recordNo)->update($dataFor4App);
                }
                $updated = $obApplication->update($data);
            } else if ($row->status == 'disapprove') {
                $data = [
                    $approverStage => $approver_id,
                    'forwardto' => 0,
                    'FinalStatus' => 2,
                    'Remarks' => $empController->approverRemarks(2, $approver_id)
                ];
                OblApproval::where('RecordNo', $recordNo)->delete();
                $updated = $obApplication->update($data);
            }
        }

        $response = [
            'message' => 'Approval Successfully Saved',
            'status' => 201
        ];

        return response($response, 201);
    }



    public function extractOb(Request $request)
    {
        $request->validate([
            'emp_id' => 'required',
            'startDate' => 'required',
            'endDate' => 'required',
        ]);

        return ObApplication::selectRaw("RecordNo, DateFiled, Origin, Destination, (DepDate) AS StartDate, (ArvDate) AS EndDate, (EstNoDays) AS NoOfDays, Purpose, (Approved1) AS stat, Remarks, CASE WHEN FinalStatus = 1 THEN 1
            WHEN Approved1 > 0 THEN 1
            WHEN Approved2 > 0 THEN 1
            WHEN Approved3 > 0 THEN 1
            WHEN Approved4 > 0 THEN 1
            WHEN Approved5 > 0 THEN 1
            WHEN FinalStatus = 2 THEN 2
            WHEN Cancelled = 1 THEN 3
            WHEN is_deleted = 1 THEN 4
            ELSE 0 END as FinalStatus")
            ->whereBetween('DepDate', [$request->startDate, $request->endDate])
            ->where('EmpId', $request->emp_id)
            ->get();
    }

    public function saveObArrival(Request $request)
    {
        try {
            DB::connection("pis")->transaction(function () use ($request) {
                ObApplication::where("RecordNo", $request->RecordNo)->update([
                    "Edited" => 1,
                    "ArvDate" => Carbon::parse($request->ArvDate)->format("m/d/Y h:ia"),
                    "ActNoDays" => $request->ActNoDays,
                    "accomplishment" => $request->accomplishment,
                    "ArvDateEdit" => Carbon::now()->format("m/d/Y h:ia")
                ]);

                $checkrec = FieldWork::where("ReferenceNo", $request->RecordNo);
                $checkold = FieldWork::where("EmpId", $request->EmpId)
                    ->where("OrigLoc", $request->Origin)
                    ->where("DestLoc", $request->Destination)
                    ->whereRaw("FORMAT(FileDate, yyyy-MM-dd) = ?", [Carbon::parse($request->DateFiled)->format("Y-m-d")])
                    ->whereRaw("FORMAT(bDepTime, 'yyyy-MM-dd HH:mm') = ?", [Carbon::parse($request->DeptDate)->format("Y-m-d h:i")]);
                $query = (clone $checkrec)->first() ? $checkrec : $checkold;

                $query->update([
                    "EstNumDays" => $request->ActNoDay,
                    "HROStatus" => "Approved",
                    "ActNumDaysDuty" => $request->ActNoDay,
                    "dArvDate" => Carbon::parse($request->ArvDate)->format("m/d/Y"),
                    "dArvTime" => Carbon::parse($request->ArvDate)->format("m/d/Y h:ia"),
                    "ConPer" => $request->ContactName,
                    "Done" => 1,
                    "ArvDateEdit" => Carbon::now()->format("m/d/Y"),
                    "accomplishment" => $request->accomplishment
                ]);
            });
            return response()->json(["message" => "Success"], 201);
        } catch (Exception $e) {
            DB::connection("pis")->rollBack();
            return response()->json(["message" => $e->getMessage()], 400);
        }
    }

    public function getForObArrival($empid)
    {
        $currentYear = Carbon::now()->format("Y");

        return ObApplication::whereYear("DateFiled", $currentYear)
            ->where("EmpId", $empid)
            ->where("Edited", 0)
            ->where(function ($query) {
                $query->whereNull("ArvDate")
                    ->orWhere("ArvDate", "");
            })
            ->where("FinalStatus", 1)
            ->where("is_deleted", 0)
            ->orderBy("DepDate")
            ->orderBy("DateFiled")
            ->get();
    }


    public function getForApprovals($id)
    {
        $status = OblApproval::where('ApproverID', $id)->join('tEmployee', 'tLBT_4ApprOb.EmpID', '=', 'tEmployee.EmpID')->join('tLBT_ObHist', 'tLBT_4ApprOb.RecordNo', '=', 'tLBT_ObHist.RecordNo')->get();
        return $status;
    }

    public function getExtractData(Request $request) {}
}
