<?php

namespace App\Http\Controllers;

use App\Events\Notification\NotificationEvent;
use App\Models\LeaveApplication;
use Illuminate\Http\Request;
use App\Http\Controllers\EmployeeController;
use App\Models\LBTUsers;
use App\Models\LeaveApproval;
use App\Models\LeaveDocuments;
use App\Models\SubmitDocuments;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

class LeaveApplicationController extends Controller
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
            'LeaveType' => 'required',
            'OrigSched' => 'required',
            'StartDate' => 'required',
            'EndDate' => 'required',
            'NoOfDays' => 'required',
            'Reason' => 'required',
            'forwardto' => 'required'
        ]);

        DB::connection("pis")->beginTransaction();
        // Checking uli sa api side para di mag duplicate
        $check = json_decode($this->isLeaveExists($request)->getContent(), true);
        if ($check["isFiled"] == 1) return response($response = [
            'message' => $check["message"],
            'status' => 400,
        ], 400);

        // Check sick leave
        if (in_array($request->LeaveType, ["SL", "BL", "PL", "ML", "MCL"])) {
            ["NeededDocument" => $NeededDocument, "Message" => $Message] = $this->checkFiledSL($request);
            if ($NeededDocument > 0) return response($response = [
                'message' => $Message,
                'status' => 400,
            ], 400);
        }

        $created = LeaveApplication::create($request->all());

        if ($created) {
            $dataForApproval = [
                'EmpId' => $request->EmpId,
                'ApproverId' => $request->forwardto,
                'RecordNo' => $created->RecordNo,
                'cStatus' => 'PENDING',
                'ApprLevel' => 1,
                'DateForwarded' => $request->DateFiled
            ];
            $approvalCreated = LeaveApproval::insert($dataForApproval);
            if ($approvalCreated) {
                $response = [
                    'message' => 'Leave Application Successfully Saved.',
                    'status' => 201,
                ];

                event(new NotificationEvent(
                    (object) array_merge(
                        $request->all(),
                        ['type' => 'lvobotwfh/lv']
                    )
                ));

                // -- Check then apply leave document
                $this->useLeaveDocument($request->LeaveType, $request->EmpId, $created->RecordNo);

                DB::connection("pis")->commit();
                return response($response, 201);
            } else {
                $response = [
                    'message' => 'Something went wrong',
                    'status' => 404
                ];
                DB::connection("pis")->rollBack();
                return response($response, 404);
            }
        } else {
            DB::connection("pis")->rollBack();
            return response($created->error(), 400);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\LeaveApplication  $leaveApplication
     * @return \Illuminate\Http\Response
     */
    public function show(LeaveApplication $leaveApplication)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\LeaveApplication  $leaveApplication
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, LeaveApplication $leaveApplication)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\LeaveApplication  $leaveApplication
     * @return \Illuminate\Http\Response
     */
    public function destroy(LeaveApplication $leaveApplication)
    {
        //
    }

    private function useLeaveDocument($LeaveType, $EmpId, $RecordNo)
    {
        try {
            $Documents = SubmitDocuments::selectRaw("tLBT_SubmitDocs.DocNo, tLBT_Docs.DocName")
                ->leftJoin("tLBT_Docs", "tLBT_SubmitDocs.DocNo", "=", "tLBT_Docs.DocNo")
                ->where("tLBT_SubmitDocs.LvType", $LeaveType)
                ->first();

            if (!$Documents || is_null($Documents)) return;

            return LeaveDocuments::where("LvType", $LeaveType)
                ->where("EmpId", $EmpId)
                ->where("Posted", 0)
                ->update([
                    "FiledOn" => Carbon::now()->format("Y-m-d h:i:s"),
                    "RecordNo" => $RecordNo,
                    "Posted" => 1
                ]);
        } catch (Exception $e) {
            throw $e;
        }
    }

    private function checkTotalNoOfDays($empid, $startdate)
    {
        $application = LeaveApplication::select("NoOfDays")
            ->where(function ($query) {
                $query->whereNull("is_deleted")
                    ->orWhere("is_deleted", 0);
            })
            ->where(function ($query) {
                $query->whereNull("Cancelled")
                    ->orWhere("Cancelled", 0);
            })
            ->where("LeaveType", "SL")
            ->where('EmpId', $empid)
            ->whereDate("StartDate", "<=", $startdate)
            ->whereDate("EndDate", ">=", $startdate)
            ->first();

        return $application ? floatval($application->NoOfDays) : 0;
    }

    // -- Only for Sick Leave that exceeds 2.5 days
    private function checkFiledSL(Request $request)
    {
        $docuneeded = 0;
        $message = "";
        $condition = true;
        $startdate = Carbon::parse($request->StartDate);
        $count = floatval($request->NoOfDays);

        // -- Check if sick leave is connected to past leave
        while ($condition) {
            $startdate = $startdate->subDay();
            $noofdays = $this->checkTotalNoOfDays($request->EmpId, $startdate);

            if ($noofdays == 0) {
                $condition = false;
                break;
            }

            $count += floatval($noofdays) == 0.5 ? 0.5 : 1;
        }

        if ($count < 3 && $request->LeaveType == "SL") return [
            "NeededDocument" => $docuneeded,
            "Message" => $message
        ];

        $Documents = SubmitDocuments::selectRaw("tLBT_SubmitDocs.DocNo, tLBT_Docs.DocName")
            ->leftJoin("tLBT_Docs", "tLBT_SubmitDocs.DocNo", "=", "tLBT_Docs.DocNo")
            ->where("tLBT_SubmitDocs.LvType", $request->LeaveType)
            ->get();

        if (count($Documents) <= 0) return [
            "NeededDocument" => $docuneeded,
            "Message" => $message
        ];

        foreach ($Documents as $document) {
            // -- Check if required document has been submitted
            $lvdocu = LeaveDocuments::where("LvType", $request->LeaveType)
                ->where("EmpId", $request->EmpId)
                ->where("Posted", 0)
                ->where("DocNo", $document->DocNo)
                ->first();

            if ($lvdocu) continue;

            $message = $message == "" ? "Document/s needed before proceeding with the application is/are " . $document->DocName : " " . $document->DocName;
            $docuneeded++;
        }

        return [
            "NeededDocument" => $docuneeded,
            "Message" => $message
        ];
    }

    public function isLeaveExists(Request $request)
    {
        $isFiled = LeaveApplication::where('StartDate', $request->StartDate)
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
                'message' => 'Leave Application already filed on this date',
                'data' => $isFiled,
                'isFiled' => 1,
                'status' => 200
            ];

            return response($response, 200);
        } else {
            $response = [
                'message' => 'Leave Application not yet filed on this date',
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
            $leaveApplication = LeaveApplication::find($row->recordNo);
            $approver = LBTUsers::where('EmpId', $leaveApplication->EmpId)->first();

            $recordNo = $row->recordNo;
            $emp_id = $leaveApplication->EmpId;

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

                LeaveApproval::where('RecordNo', $recordNo)->update($dataFor4App);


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
                        'LastApprover' => $empController->approverRemarks(1, $approver_id)
                    ];
                    LeaveApproval::where('RecordNo', $recordNo)->delete();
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

                    LeaveApproval::where('RecordNo', $recordNo)->update($dataFor4App);
                }

                $updated = $leaveApplication->update($data);
            } else if ($row->status == 'disapprove') {
                $data = [
                    $approverStage => $approver_id,
                    $approverDate => date('Y/m/d'),
                    'forwardto' => 0,
                    'FinalStatus' => 2,
                    'LastApprover' => $empController->approverRemarks(2, $approver_id)
                ];

                LeaveApproval::where('RecordNo', $recordNo)->delete();

                $updated = $leaveApplication->update($data);
            }
        }

        $response = [
            'message' => 'Approval Successfully Saved',
            'status' => 201
        ];

        return response($response, 201);
    }


    public function extractLeave(Request $request)
    {
        $request->validate([
            'emp_id' => 'required',
            'startDate' => 'required',
            'endDate' => 'required',
        ]);

        return LeaveApplication::selectRaw("RecordNo, DateFiled, RTRIM(LeaveType) AS type, Origin='n/a', Destination='n/a', StartDate, EndDate, NoOfDays, (Reason) AS Purpose, (Approved1) AS stat, (LastApprover) AS Remarks, CASE WHEN FinalStatus = 1 THEN 1
            WHEN Approved1 > 0 THEN 1
            WHEN Approved2 > 0 THEN 1
            WHEN Approved3 > 0 THEN 1
            WHEN Approved4 > 0 THEN 1
            WHEN Approved5 > 0 THEN 1
            WHEN FinalStatus = 2 THEN 2
            WHEN Cancelled = 1 THEN 3
            WHEN is_deleted = 1 THEN 4
            ELSE 0 END as FinalStatus")
            ->whereBetween('StartDate', [$request->startDate, $request->endDate])
            ->where('EmpId', $request->emp_id)
            ->orderBy('DateFiled')
            ->get();
    }


    public function getForApprovals($id)
    {
        $status = LeaveApproval::where('ApproverID', $id)->join('tEmployee', 'tLBT_4ApprLv.EmpId', '=', 'tEmployee.EmpID')->join('tLBT_LvHist', 'tLBT_4ApprLv.RecordNo', '=', 'tLBT_LvHist.RecordNO')->get();
        return $status;
    }
}
