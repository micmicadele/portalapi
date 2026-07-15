<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\ScheduledLeave;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Events\Validated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SchedLeaveController extends Controller
{
    // -- Rules for Form Schedule Leave
    public function rules()
    {
        $rules = [
            'empid' => 'required',
            'leaveFrom' => 'required',
            'leaveTo' => 'required',
            'totalLeave' => 'required',
            'modifiedAt' => 'required',
            'reschedReference' => 'required',
        ];

        return $rules;
    }

    // -- Use Validator for rules and request
    public function validator($request)
    {
        $validator = Validator::make($request, $this->rules());

        if ($validator->fails()) {
            return response()->json($validator->errors()->first());
        }
    }

    // -- Getting all Branch Holiday
    public function getBranchHolidays($BranchCode)
    {
        // -- Date Format
        date_default_timezone_set("Asia/Hong_Kong");

        $currentYear = date("Y");

        try {
            $holiday = DB::connection("pis")
                ->table('lbHolCal')
                ->select('CalDate')
                ->whereYear('CalDate', '=', $currentYear)
                ->where('Branch', '=', $BranchCode)
                ->orderBy('CalDate', 'asc')
                ->get();

            if ($holiday) {
                return response()->json($holiday, 200);
            } else {
                return response()->json(["message" => "No data found!"], 404);
            }
        } catch (\Exception $e) {
            return response()->json(["message" => $e->getMessage()], 400);
        }
    }

    // -- Get TimeID
    public function getTimeID($empID)
    {
        try {
            $timeid = User::select(DB::raw("
                CASE WHEN lbTimeSched.timein1 is NULL THEN '1' ELSE 'work' END as Monday ,
                CASE WHEN lbTimeSched.timeintue1 is NULL THEN '2' ELSE 'work' END as Tuesday,
                CASE WHEN lbTimeSched.timeinwed1 is NULL THEN '3' ELSE 'work' END as Wednesday,
                CASE WHEN lbTimeSched.timeinthu1 is NULL THEN '4' ELSE 'work' END as Thursday,
                CASE WHEN lbTimeSched.timeinfri1 is NULL THEN '5' ELSE 'work' END  as Friday,
                CASE WHEN lbTimeSched.timeinsat1 is NULL THEN '6' ELSE 'work' END  as Saturday,
                CASE WHEN lbTimeSched.timeinsun1 is NULL THEN '0' ELSE 'work' END as Sunday"))
                ->leftJoin("lbTimeSched", "lbTimeSched.timeid", "=", "tEmployee.TimeID")
                ->where("tEmployee.empID", $empID)
                ->first();

            if ($timeid) {
                return response()->json($timeid, 200);
            } else {
                return response()->json(["message" => "No data found!"], 404);
            }
        } catch (\Exception $e) {
            return response()->json(["message" => $e->getMessage()], 400);
        }
    }


    // -- Insert scheduled leave to tScheduledLeave
    public function saveLeave(Request $request)
    {
        // -- Date Format
        date_default_timezone_set("Asia/Hong_Kong");

        // -- Use Validator function
        $this->validator($request->all());

        // DB::transaction(function () use ($request) {
        try {
            // -- get current year
            $currentYear = date("Y");

            // change date format from request
            $from = Carbon::parse($request->leaveFrom);
            $leaveFrom = $from->format('Y-m-d');
            $to = Carbon::parse($request->leaveTo);
            $leaveTo = $to->format('Y-m-d');
            $modify = Carbon::parse($request->modifiedAt);
            $modifiedAt = $modify->format('Y-m-d');

            // -- If Save Leave on Update
            $type = $request->leaveType;
            if ($type == 1) {
                $sched = ScheduledLeave::create([
                    "empID" => $request->empid,
                    "leaveFrom" => $leaveFrom,
                    "leaveTo" => $leaveTo,
                    "totalLeave" => $request->totalLeave,
                    "nyear" => $currentYear,
                    "modifiedBy" => $request->empid,
                    "modifiedAt" => $modifiedAt,
                    "isRescheduled" => 0,
                    "reschedReference" => $request->reschedReference,
                ]);
            }

            // -- LeaveonUpdate
            else if ($type == 2) {
                $sched = ScheduledLeave::create([
                    "empID" => $request->empid,
                    "leaveFrom" => $leaveFrom,
                    "leaveTo" => $leaveTo,
                    "totalLeave" => $request->totalLeave,
                    "nyear" => $currentYear,
                    "modifiedBy" => $request->empid,
                    "modifiedAt" => $modifiedAt,
                    "isRescheduled" => 2,
                    "reschedReference" => $request->reschedReference,
                ]);
            }

            if ($sched) {
                return response()->json(['message' => 'inserted'], 200);
            }
        } catch (\Exception $e) {
            return response()->json(['Error: ' => $e->getMessage()], 400);
        }
        // });
    }

    // -- Getting all Schedule Leave
    public function getSchedLeave(Request $request)
    {
        // -- Date Format
        date_default_timezone_set("Asia/Hong_Kong");

        try {
            $type = $request->type;

            // -- get current year
            $currentYear = date("Y");

            // -- All
            if ($type == 1) {
                $leave = ScheduledLeave::select(
                    "id",
                    "empID",
                    DB::raw("FORMAT(leaveFrom, 'dddd, MMMM dd') as leaveFrom"),
                    DB::raw("FORMAT(leaveTo, 'dddd, MMMM dd') as leaveTo"),
                    'nyear',
                    'totalLeave',
                    "isRescheduled"
                )
                    ->where([
                        ['empid', $request->empid],
                        ['nyear', $currentYear],
                        // ['isRescheduled', '!=', 1],
                    ])
                    ->get();
            }

            // -- All Finalized
            else if ($type == 2) {
                $leave = ScheduledLeave::where([
                    ['empid', $request->empid],
                    ['nyear', $currentYear],
                    ['isRescheduled', 2],
                ])->get();
            }

            if ($leave) {
                return response()->json($leave, 200);
            } else {
                return response()->json(["message" => "No data found!"], 404);
            }
        } catch (\Exception $e) {
            return response()->json(["error: " => $e->getMessage()], 400);
        }
    }

    // -- Getting specific leave
    public function getSingleRecord(Request $request)
    {
        // -- Date Format
        date_default_timezone_set("Asia/Hong_Kong");

        try {
            // -- get current year
            $currentYear = date("Y");

            $leave = ScheduledLeave::where([
                ['id', $request->id],
                ['empid', $request->empid],
                ['nyear', $currentYear],
            ])->get();

            if ($leave) {
                return response()->json($leave, 200);
            } else {
                return response()->json(['message' => 'No data found!'], 404);
            }
        } catch (\Exception $e) {
            return response()->json(["message" => $e->getMessage()], 400);
        }
    }

    // -- Reschedule Leave
    public function updateLeave(Request $request)
    {
        // -- Date Format
        date_default_timezone_set("Asia/Hong_Kong");

        DB::transaction(function () use ($request) {
            try {
                $sched = ScheduledLeave::findOrFail($request->id);

                // -- Update Scheduled Leave Data
                $sched->where([
                    ["id", $request->id],
                    ["empID", $request->empid],
                ])->update([
                    "leaveFrom" => $request->leaveFrom,
                    "leaveTo" => $request->leaveTo,
                    "totalLeave" => $request->totalLeave,
                    "modifiedBy" => $request->empid,
                    "modifiedAt" => $request->modifiedAt,
                    "isRescheduled" => 1,
                ]);
            } catch (\Exception $e) {
                return response()->json(['Error: ' => $e->getMessage()], 400);
            }
        });
    }

    // -- Post Schedule
    public function postSchedule($empid)
    {
        // -- Date Format
        date_default_timezone_set("Asia/Hong_Kong");

        DB::transaction(function () use ($empid) {
            try {

                // -- get current year
                $currentYear = date("Y");

                ScheduledLeave::where([
                    ["empID", $empid],
                    ["isRescheduled", '!=', 1],
                    ["nyear", $currentYear]
                ])->update([
                    "isRescheduled" => 0,
                ]);
            } catch (\Exception $e) {
                return response()->json(["error: " => $e->getMessage()], 400);
            }
        });
    }

    // -- Delete Schedule
    public function deleteSchedule(Request $request)
    {
        // -- Date Format
        date_default_timezone_set("Asia/Hong_Kong");

        DB::transaction(function () use ($request) {
            try {
                // -- get current year
                $currentYear = date("Y");

                $sched = ScheduledLeave::where([
                    ['empID', $request->empID],
                    ['id', $request->id],
                    ['nyear', $currentYear],
                    ['isRescheduled', 0]
                ])->delete();

                if ($sched) {
                    return response()->json(['message' => "Success"], 200);
                } else {
                    return response()->json(["error" => "Error in query"], 400);
                }
            } catch (\Exception $e) {
                return response()->json(['Error: ' => $e->getMessage()], 400);
            }
        });
    }

    // -- Check Duplicates
    public function checkForDuplicates(Request $request)
    {
        try {
            $type = $request->type;
            $datefrom = $request->datefrom;
            $dateto = $request->dateto;

            if ($type == 1) {
                $duplicate = ScheduledLeave::where([
                    ['empid', $request->empid],
                    ['isRescheduled', '!=', 1],
                ])->where(function ($query) use ($datefrom, $dateto) {
                    $query->where([
                        ['leaveFrom', '<=', $datefrom],
                        ['leaveTo', '>=', $dateto]
                    ])->orWhere([
                        ['leaveFrom', '>=', $datefrom],
                        ['leaveTo', '<=', $dateto]
                    ]);
                })->get();
            } else if ($type == 2) {
                $duplicate = ScheduledLeave::where([
                    ['empid', $request->empid],
                    ['isRescheduled', '!=', 0],
                    ['isRescheduled', '!=', 1],
                    ['id', $request->id]
                ])->where(function ($query) use ($datefrom, $dateto) {
                    $query->where([
                        ['leaveFrom', '<=', $datefrom],
                        ['leaveTo', '<=', $dateto]
                    ])->orWhere([
                        ['leaveFrom', '>=', $datefrom],
                        ['leaveTo', '<=', $dateto]
                    ]);
                })->get();
            }

            if ($duplicate) {
                return response()->json($duplicate, 200);
            } else {
                return response()->json(["message" => "No data found!"], 404);
            }
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
