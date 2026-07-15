<?php

namespace App\Http\Controllers;

use App\Events\Notification\NotificationEvent;
use App\Models\Branch;
use App\Models\CdrApproval;
use Illuminate\Support\Facades\DB;

use App\Models\CrdApplication;
use App\Models\LBTUsers;
use App\Models\TimeSched;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;

class CrdApplicationController extends Controller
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
            'Schedule' => 'required',
            'NewRestDay' => 'required',
            'NewTimeId' => 'required',
            'NoOfDays' => 'required',
            'Reason' => 'required',
            'forwardto' => 'required'
        ]);

        // Checking uli sa api side para di mag duplicate
        $check = json_decode($this->isCrdExists($request)->getContent(), true);
        if ($check["isFiled"] == 1) return response($response = [
            'message' => $check["message"],
            'status' => 400,
        ], 400);

        $maxId = CrdApplication::max('RecordNo') + 1;
        $Date1 = intval(date('w', strtotime($request->Schedule)));
        $today = date("Y-m-d H:i:s.v");

        $request->merge([
            'TimeId2' => $request->NewTimeId,
            'RecordNo' => $maxId,
            'DateFiled' => $today,
            'DateForwarded' => date("m/d/Y", strtotime($today))
        ]);

        $user = User::where("EmpID", $request->EmpId)->first();
        $timesched = $this->getTimeSched($Date1, $user->TimeID);

        if ($timesched != '') {
            $request->merge([
                'TimeId1' => $timesched->timeid
            ]);
        } else {
            return response()->json("No Data Found!");
        }

        try {
            $create = CrdApplication::create([
                "DateFiled" => $request->DateFiled,
                "EmpId" => $request->EmpId,
                "Date1" => $request->Schedule,
                "Date2" => $request->NewRestDay,
                "TimeId1" => $request->TimeId1,
                "TimeId2" => $request->TimeId2,
                "Reason" => $request->Reason,
                "FinalStatus" => 0,
                "Cancelled" => 0,
                "Uploaded" => 0,
                "Remarks" => '',
                "numdays" => $request->NoOfDays
            ]);

            CdrApproval::create([
                "ApproverID" => $request->forwardto,
                "EmpId" => $request->EmpId,
                "RecordNo" => $create->RecordNo,
                "cStatus" => 'PENDING',
                "ApprLevel" => 1,
                "DateForwarded" => $request->DateForwarded
            ]);

            $datalist = $this->getExtractData($request->EmpId, $create->RecordNo);

            $response = [
                'message' => 'CDR Application Successfully Saved.',
                'datalist' => $datalist,
                'status' => 201,
            ];


            event(new NotificationEvent(
                (object) array_merge(
                    $request->all(),
                    ['type' => 'lvobotwfh/crd']
                )
            ));

            return response($response, 201);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Error: ' . $e,
                "status" => 400
            ]);
        }
    }

    public function getExtractData($EmpId, $RecordNo)
    {

        $signatories = [];
        $branch = $this->getUserBranch($EmpId);
        $cdrdetails = CrdApplication::select('DateFiled', 'Date1', 'Date2', 'Reason', 'numdays')
            ->where([
                ['empid', $EmpId],
                ['recordno', $RecordNo]
            ])
            ->first();


        // Getting Signatories
        $empdetails = $this->getEmployeeDetails($EmpId);
        $signatorydetails = LBTUsers::select('Supervisor', 'Manager', 'Executive1', 'Executive2', 'Executive3')
            ->where('EmpId', $EmpId)
            ->first();


        $signatory = [intval($signatorydetails->Supervisor), intval($signatorydetails->Manager), intval($signatorydetails->Executive1), intval($signatorydetails->Executive2), intval($signatorydetails->Executive3)];
        array_push($signatories, ["signid" => $EmpId, "signname" => $empdetails->wname, "position" => $empdetails->positn, "department" => $empdetails->Department]);

        for ($x = 0; $x < count($signatory); $x++) {
            $empdetails = $this->getEmployeeDetails($signatory[$x]);
            if ($signatory[$x] != 0) {
                array_push($signatories, ["signid" => $EmpId, "signname" => $empdetails->wname, "position" => $empdetails->positn, "department" => $empdetails->Department]);
            }
        }
        return ['signatory' => $signatories, 'branch' => $branch, 'cdr' => $cdrdetails];
    }

    public function isCrdExists(Request $request)
    {
        $isFiled = CrdApplication::where("Date1", $request->Date1)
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
                'message' => 'Crd Application already filed on this date',
                'data' => $isFiled,
                'isFiled' => 1,
                'status' => 200
            ];

            return response($response, 200);
        } else {
            $response = [
                'message' => 'Crd Application not yet filed on this date',
                'isFiled' => 0,
                'data' => $isFiled,
                'status' => 200
            ];

            return response($response, 200);
        }
    }

    public function getTimeSched($dow, $timeId)
    {
        $result = '';

        $timeSched = TimeSched::selectRaw("CONVERT(varchar(8), timein1, 108) As monday1, CONVERT(varchar(8), timeout1, 108) As monday1a, CONVERT(varchar(8), timeout2, 108) As monday2, CONVERT(varchar(8), timeintue1, 108) As tuesday1, CONVERT(varchar(8), timeouttue1, 108) As tuesday1a, CONVERT(varchar(8), timeouttue2, 108) As tuesday2, CONVERT(varchar(8), timeinwed1, 108) As wednesday1, CONVERT(varchar(8), timeoutwed1, 108) As wednesday1a, CONVERT(varchar(8), timeoutwed2, 108) As wednesday2")
            ->where("TimeId", $timeId)
            ->first();

        if (!is_null($timeSched->monday1)) {
            $timeIn = trim($timeSched->monday1);
            $timeOut = trim($timeSched->monday2);
            if (empty($timeOut)) {
                $timeOut = trim($timeSched->monday1a);
            }
        } else if (!is_null($timeSched->tuesday1)) {
            $timeIn = trim($timeSched->tuesday1);
            $timeOut = trim($timeSched->tuesday2);
            if (empty($timeOut)) {
                $timeOut = trim($timeSched->tuesday1a);
            }
        } else {
            $timeIn = trim($timeSched->wednesday1);
            $timeOut = trim($timeSched->wednesday2);
            if (empty($timeOut)) {
                $timeOut = trim($timeSched->wednesday1a);
            }
        }

        if ($dow == 0) {
            $result = TimeSched::whereRaw("(CONVERT(varchar(8), timeinsun1, 108) = '" . $timeIn . "')")
                ->whereRaw("(CONVERT(varchar(8), timeoutsun2, 108) = '" . $timeOut . "') or (CONVERT(varchar(8), timeoutsun1, 108) = '" . $timeOut . "')")
                ->whereNotNull("timeinsun1")
                ->first();
        }
        if ($dow == 1) {
            $result = TimeSched::whereRaw("(CONVERT(varchar(8), timein1, 108) = '" . $timeIn . "')")
                ->whereRaw("(CONVERT(varchar(8), timeout2, 108) = '" . $timeOut . "') or (CONVERT(varchar(8), timeout1, 108) = '" . $timeOut . "')")
                ->whereNotNull("timein1")
                ->first();
        }
        if ($dow == 2) {
            $result = TimeSched::whereRaw("(CONVERT(varchar(8), timeintue1, 108) = '" . $timeIn . "')")
                ->whereRaw("(CONVERT(varchar(8), timeouttue2, 108) = '" . $timeOut . "') or (CONVERT(varchar(8), timeouttue1, 108) = '" . $timeOut . "')")
                ->whereNotNull("timeintue1")
                ->first();
        }
        if ($dow == 3) {
            $result = TimeSched::whereRaw("(CONVERT(varchar(8), timeinwed1, 108) = '" . $timeIn . "')")
                ->whereRaw("(CONVERT(varchar(8), timeoutwed2, 108) = '" . $timeOut . "') or (CONVERT(varchar(8), timeoutwed1, 108) = '" . $timeOut . "')")
                ->whereNotNull("timeinwed1")
                ->first();
        }
        if ($dow == 4) {
            $result = TimeSched::whereRaw("(CONVERT(varchar(8), timeinthu1, 108) = '" . $timeIn . "')")
                ->whereRaw("(CONVERT(varchar(8), timeoutthu2, 108) = '" . $timeOut . "') or (CONVERT(varchar(8), timeoutthu1, 108) = '" . $timeOut . "')")
                ->whereNotNull("timeinthu1")
                ->first();
        }
        if ($dow == 5) {
            $result = TimeSched::whereRaw("(CONVERT(varchar(8), timeinfri1, 108) = '" . $timeIn . "')")
                ->whereRaw("(CONVERT(varchar(8), timeoutfri2, 108) = '" . $timeOut . "') or (CONVERT(varchar(8), timeoutfri1, 108) = '" . $timeOut . "')")
                ->whereNotNull("timeinfri1")
                ->first();
        }
        if ($dow == 6) {
            $result = TimeSched::whereRaw("(CONVERT(varchar(8), timeinsat1, 108) = '" . $timeIn . "')")
                ->whereRaw("(CONVERT(varchar(8), timeoutsat2, 108) = '" . $timeOut . "') or (CONVERT(varchar(8), timeoutsat1, 108) = '" . $timeOut . "')")
                ->whereNotNull("timeinsat1")
                ->first();
        }

        return $result;
    }

    public function setTimeId($dayOfWeek)
    {
        $timeId = 0;

        if ($dayOfWeek === 0) {
            $timeId = 3;
        } else if ($dayOfWeek === 1) {
            $timeId = 5;
        } else if ($dayOfWeek === 2) {
            $timeId = 6;
        } else if ($dayOfWeek === 3) {
            $timeId = 7;
        } else if ($dayOfWeek === 4) {
            $timeId = 8;
        } else if ($dayOfWeek === 5) {
            $timeId = 9;
        } else if ($dayOfWeek === 6) {
            $timeId = 10;
        }

        return $timeId;
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\CrdApplication  $crdApplication
     * @return \Illuminate\Http\Response
     */
    public function show(CrdApplication $crdApplication)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\CrdApplication  $crdApplication
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, CrdApplication $crdApplication)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\CrdApplication  $crdApplication
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request)
    {
        //

        $request->validate([
            'EmpId' => 'required',
            'DateFiled' => 'required',
            'Date1' => 'required',
            'Date2' => 'required',
            'Reason' => 'required',
            'forwardto' => 'required'
        ]);

        $created = CrdApplication::create($request->all());

        if ($created) {

            $dataForApproval = [
                'EmpId' => $request->EmpId,
                'ApproverId' => $request->forwardto,
                'RecordNo' => $created->RecordNo,
                'cStatus' => 'PENDING',
                'ApprLevel' => 1,
                'DateForwarded' => $request->DateFiled
            ];

            $approvalCreated = CdrApproval::insert($dataForApproval);


            if ($approvalCreated) {

                $response = [
                    'message' => 'Crd Application Successfully Saved.',
                    'status' => 201,
                ];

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

    public function extractCrd(Request $request)
    {
        $request->validate([
            'emp_id' => 'required',
            'startDate' => 'required',
            'endDate' => 'required',
        ]);

        return CrdApplication::selectRaw("EmpId, RecordNo, DateFiled, type = 'CHANGE REST-DAY', (Date1) AS StartDate, (Date2) AS EndDate, (Reason) AS Purpose, (Approved1) AS stat, Remarks, CASE WHEN FinalStatus = 1 THEN 1
            WHEN Approved1 > 0 THEN 1
            WHEN Approved2 > 0 THEN 1
            WHEN Approved3 > 0 THEN 1
            WHEN Approved4 > 0 THEN 1
            WHEN Approved5 > 0 THEN 1
            WHEN FinalStatus = 2 THEN 2
            WHEN Cancelled = 1 THEN 3
            WHEN is_deleted = 1 THEN 4
            ELSE 0 END as FinalStatus")
            ->whereBetween('Date1', [$request->startDate, $request->endDate])
            ->where('EmpId', $request->emp_id)
            ->get();
    }

    public function getForApprovals($id)
    {
        return CdrApproval::where('ApproverID', $id)->join('tEmployee', 'tLBT_4ApprCdr.EmpID', '=', 'tEmployee.EmpID')->join('tLBT_CdrHist', 'tLBT_4ApprCdr.RecordNo', '=', 'tLBT_CdrHist.RecordNo')->get();
    }

    public function getUserBranch($empid)
    {
        $emp = User::select('Division')->where('EmpID', $empid)->first();
        return Branch::select('BrLoc', 'BrAddress', 'Company')->where('BrLoc', $emp->Division)->first();
    }

    public function getEmployeeDetails($empid)
    {
        return User::selectRaw("CONCAT(RTRIM(Fname), ' ', LEFT(Mname,1), '. ', RTRIM(Lname), ' ', RTRIM(Suffix)) as wname, Division, Department, positn")
            ->where("empid", $empid)
            ->first();
    }
}
