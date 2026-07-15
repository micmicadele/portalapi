<?php

namespace App\Http\Controllers;

use App\Events\Notification\NotificationEvent;
use App\Models\OblApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\EmployeeController;
use App\Models\LBTUsers;
use App\Models\OblApproval;
use Carbon\Carbon;
use Exception;

class OblApplicationController extends Controller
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
            'EmpID' => 'required',
            'DateFiled' => 'required',
            'OBDate' => 'required',
            'Purpose' => 'required',
            'forwardto' => 'required'
        ]);

        // Checking uli sa api side para di mag duplicate
        $check = json_decode($this->isOblExists($request)->getContent(), true);
        if ($check["isFiled"] == 1) return response($response = [
            'message' => $check["message"],
            'status' => 400,
        ], 400);

        try {
            DB::connection("pis")->transaction(function () use ($request) {
                $obl = OblApplication::select("RecordNo")->orderByDesc("uid")->first();
                $maxId = $obl ? (intval($obl->RecordNo) + 1) : 1000000001;

                OblApplication::create([
                    "RecordNo" => $maxId,
                    "EmpID" => $request->EmpID,
                    "DateFiled" => $request->DateFiled,
                    "OBDate" => Carbon::parse($request->OBDate)->format("Y-m-d H:i"),
                    "Purpose" => $request->Purpose,
                    "forwardto" => $request->forwardto
                ]);

                OblApproval::create([
                    "RecordNo" => $maxId,
                    "EmpId" => $request->EmpID,
                    "ApproverID" => $request->forwardto,
                    "cStatus" => "PENDING",
                    "ForLunch" => 1,
                    "ApprLevel" => 1,
                    "DateForwarded" => $request->DateFiled
                ]);
            });
            $response = [
                'message' => 'OBL Application Successfully Saved.',
                'status' => 201,
            ];

            event(new NotificationEvent(
                (object) array_merge(
                    $request->all(),
                    ['type' => 'lvobotwfh/obl']
                )
            ));

            return response($response, 201);
        } catch (Exception $e) {
            return response(["message" => $e->getMessage()], 401);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\OblApplication  $oblApplication
     * @return \Illuminate\Http\Response
     */
    public function show(OblApplication $oblApplication)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\OblApplication  $oblApplication
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, OblApplication $oblApplication)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\OblApplication  $oblApplication
     * @return \Illuminate\Http\Response
     */
    public function destroy(OblApplication $oblApplication)
    {
        //
    }

    public function isOblExists(Request $request)
    {
        $isFiled = OblApplication::whereDate('OBDate', Carbon::parse($request->OBDate)->format("Y-m-d"))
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
                'message' => 'Obl Application already filed on this date',
                'data' => $isFiled,
                'isFiled' => 1,
                'status' => 200
            ];

            return response($response, 200);
        } else {
            $response = [
                'message' => 'Obl Application not yet filed on this date',
                'isFiled' => 0,
                'data' => $isFiled,
                'status' => 200
            ];

            return response($response, 200);
        }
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
            $oblApplication = OblApplication::find($row->recordNo);
            $approver = LBTUsers::where('EmpId', $oblApplication->EmpID)->first();

            $recordNo = $row->recordNo;
            $emp_id = $oblApplication->EmpID;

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

                $updated = $oblApplication->update($data);
            } else if ($row->status == 'disapprove') {
                $data = [
                    $approverStage => $approver_id,
                    'forwardto' => 0,
                    'FinalStatus' => 2,
                    'Remarks' => $empController->approverRemarks(2, $approver_id)
                ];

                OblApproval::where('RecordNo', $recordNo)->delete();

                $updated = $oblApplication->update($data);
            }
        }

        $response = [
            'message' => 'Approval Successfully Saved',
            'status' => 201
        ];

        return response($response, 201);
    }


    public function extractObl(Request $request)
    {
        $request->validate([
            'emp_id' => 'required',
            'startDate' => 'required',
            'endDate' => 'required',
        ]);

        return OblApplication::selectRaw("RecordNo, DateFiled, Origin='n/a', Destination='n/a', (OBDate) AS StartDate, (OBDate) AS EndDate, NoOfDays='n/a', Purpose, (Approved1) AS stat, Remarks, CASE WHEN FinalStatus = 1 THEN 1
            WHEN Approved1 > 0 THEN 1
            WHEN Approved2 > 0 THEN 1
            WHEN Approved3 > 0 THEN 1
            WHEN Approved4 > 0 THEN 1
            WHEN FinalStatus = 2 THEN 2
            WHEN Cancelled = 1 THEN 3
            WHEN is_deleted = 1 THEN 4
            ELSE 0 END as FinalStatus")
            ->whereBetween('OBDate', [$request->startDate, $request->endDate])
            ->where('EmpId', $request->emp_id)
            ->get();
    }


    public function getForApprovals($id)
    {
        $status = OblApproval::where('ApproverID', $id)->join('tEmployee', 'tLBT_4ApprOb.EmpId', '=', 'tEmployee.EmpID')->join('tLBT_ObLunch', 'tLBT_4ApprOb.RecordNo', '=', 'tLBT_ObLunch.RecordNo')->get();
        return $status;
    }
}
