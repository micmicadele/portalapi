<?php

namespace App\Http\Controllers;

use App\Events\Notification\NotificationEvent;
use Illuminate\Support\Facades\DB;
use App\Models\OtApplication;
use Illuminate\Http\Request;
use App\Http\Controllers\EmployeeController;
use App\Models\LBTUsers;
use App\Models\OtApproval;
use App\Models\OtType;
use Carbon\Carbon;

class OtApplicationController extends Controller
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

        $request->validate([
            'EmpId' => 'required',
            'DateFiled' => 'required',
            'OtDate' => 'required',
            'Purpose' => 'required',
            'StartTime' => 'required',
            'EndTime' => 'required',
            'forwardto' => 'required'
        ]);

        // Checking uli sa api side para di mag duplicate
        $check = json_decode($this->isOtExists($request)->getContent(), true);
        if ($check["isFiled"] == 1) return response($response = [
            'message' => $check["message"],
            'status' => 400,
        ], 400);

        $created = OtApplication::create($request->all());

        if ($created) {

            $dataForApproval = [
                'EmpId' => $request->EmpId,
                'ApproverId' => $request->forwardto,
                'RecordNo' => $created->RecordNo,
                'cStatus' => 'PENDING',
                'ApprLevel' => 1,
                'DateForwarded' => $request->DateFiled
            ];

            $approvalCreated = OtApproval::insert($dataForApproval);


            if ($approvalCreated) {
                // $difference = strtotime($request->EndTime) - strtotime($request->StartTime);
                // $daysDifference =  abs($difference/(60 * 60)/24);


                // if($daysDifference != 0 ){
                //     for($i = 1; $i <= $daysDifference; $i++){
                //         $trDate = new \DateTime($request->StartTime);
                //         $trDate->modify($i.'day');

                //         $dataForWfh = [
                //             'Projcode' => $request->Projcode,
                //             'trdate' => $trDate,
                //             'noofday' => 1
                //         ];
                //         DB::connection('pis')->table('tWFH')->insert($dataForWfh);
                //     }
                // }
                // else{
                //     $dataForWfh = [
                //         'Projcode' => $request->Projcode,
                //         'trdate' => $request->StartTime,
                //         'noofday' => 1
                //     ];
                //     DB::connection('pis')->table('tWFH')->insert($dataForWfh);
                // }


                $response = [
                    'message' => 'OT Application Successfully Saved.',
                    'status' => 201,
                ];

                event(new NotificationEvent(
                    (object) array_merge(
                        $request->all(),
                        ['type' => 'lvobotwfh/ot']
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
     * @param  \App\Models\OtApplication  $otApplication
     * @return \Illuminate\Http\Response
     */
    public function show(OtApplication $otApplication)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\OtApplication  $otApplication
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, OtApplication $otApplication)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\OtApplication  $otApplication
     * @return \Illuminate\Http\Response
     */
    public function destroy(OtApplication $otApplication)
    {
        //
    }

    public function isOtExists(Request $request)
    {
        // Check if date time is in between datetime from and to of an exisiting date filed
        $isFiled = OtApplication::whereDate('OtDate', $request->OtDate)
            ->where(function ($query) use ($request) {
                $query->where("StartTime", "<", $request->EndTime)
                    ->where("EndTime", ">", $request->StartTime);
            })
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
                'message' => 'Ot Application already filed on this date',
                'data' => $isFiled,
                'isFiled' => 1,
                'status' => 200
            ];

            return response($response, 200);
        } else {
            $response = [
                'message' => 'Ot Application not yet filed on this date',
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
            $otApplication = OtApplication::find($row->recordNo);
            $approver = LBTUsers::where('EmpId', $otApplication->EmpId)->first();

            $recordNo = $row->recordNo;
            $emp_id = $otApplication->EmpId;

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

                OtApproval::where('RecordNo', $recordNo)->update($dataFor4App);


                $response = [
                    'message' => 'Approval Successfully Saved',
                    'status' => 201
                ];

                return response($response, 201);
            } else if ($row->status == 'approve') {
                if ($empController->checkIsLastApprover($emp_id, $approver_id)) {
                    $data = [
                        $approverStage => $approver_id,
                        $approverDate => date('Y/m/d'),
                        'forwardto' => 0,
                        'FinalStatus' => 1,
                        'Remarks' => $empController->approverRemarks(1, $approver_id)
                    ];
                    OtApproval::where('RecordNo', $recordNo)->delete();
                } else {
                    $data = [
                        $approverStage => $approver_id,
                        $approverDate => date('Y/m/d'),
                        'forwardto' => $empController->getNextApprover($emp_id, $approver_id)
                    ];

                    $dataFor4App = [
                        'cStatus' => 'PENDING',
                        'ApproverID' => $empController->getNextApprover($emp_id, $approver_id),
                        'DateForwarded' => date('Y/m/d'),
                    ];

                    OtApproval::where('RecordNo', $recordNo)->update($dataFor4App);
                }

                $updated = $otApplication->update($data);
            } else if ($row->status == 'disapprove') {
                $data = [
                    $approverStage => $approver_id,
                    $approverDate => date('Y/m/d'),
                    'forwardto' => 0,
                    'FinalStatus' => 2,
                    'Remarks' => $empController->approverRemarks(2, $approver_id)
                ];

                OtApproval::where('RecordNo', $recordNo)->delete();

                $updated = $otApplication->update($data);
            }
        }

        $response = [
            'message' => 'Approval Successfully Saved',
            'status' => 201
        ];

        return response($response, 201);
    }



    public function extractOt(Request $request)
    {
        $request->validate([
            'emp_id' => 'required',
            'startDate' => 'required',
            'endDate' => 'required',
        ]);

        return OtApplication::selectRaw("RecordNo, DateFiled, EmpId, OtDate, StartTime, EndTime, Purpose, Remarks, CASE WHEN FinalStatus = 1 THEN 1
            WHEN Approved1 > 0 THEN 1
            WHEN Approved2 > 0 THEN 1
            WHEN Approved3 > 0 THEN 1
            WHEN Approved4 > 0 THEN 1
            WHEN Approved5 > 0 THEN 1
            WHEN FinalStatus = 2 THEN 2
            WHEN Cancelled = 1 THEN 3
            WHEN is_deleted = 1 THEN 4
            ELSE 0 END as FinalStatus")->whereBetween('OtDate', [$request->startDate, $request->endDate])->where('EmpId', $request->emp_id)->get();
    }


    public function getForApprovals($id)
    {
        return OtApproval::where('ApproverID', $id)->join('tEmployee', 'tLBT_4ApprOt.EmpId', '=', 'tEmployee.EmpID')->join('tLBT_OtHist', 'tLBT_4ApprOt.RecordNo', '=', 'tLBT_OtHist.RecordNO')->get();
    }

    public function getOvType()
    {
        return OtType::select('OvID', 'OvDesc', 'OvRate', 'PlusXS')->get();
    }
}
