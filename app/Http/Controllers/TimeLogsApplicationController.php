<?php

namespace App\Http\Controllers;

use App\Models\DtrBranch;
use App\Models\DtrFinal;
use App\Models\Employee;
use App\Models\LeaveApplication;
use App\Models\ObApplication;
use App\Models\TimeLogsApplication;
use Carbon\Carbon;
use DateTime;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TimeLogsApplicationController extends Controller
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

    //get time logs for the day
    public function fetchTodayLogs($emp_id)
    {
        $today = date('m/d/Y');

        $logs = TimeLogsApplication::where('empid', '=', $emp_id)->where('trdate', '=', $today)->first();

        return response($logs, 200);
    }

    // click to log
    public function clickToLog(Request $request)
    {
        date_default_timezone_set("Asia/Hong_Kong");
        $request->validate([
            'empid' => 'required',
            'datetime' => 'required',
            'type' => 'required'
        ]);

        $server = Employee::select('TimeID', 'registered_comp')->where('empid', $request->empid)->first();
        $ipv4 = gethostbyname(trim(gethostname()));

        try {
            $server = Employee::select('TimeID', 'registered_comp')->where('empid', $request->empid)->first();
            $check = DtrBranch::where('empid', $request->empid)->where('trdate', date('Y-m-d'))->first();

            $ipv4 = gethostbyname(trim(gethostname()));

            if ($server->registered_comp === $ipv4) {
                if ($check) {
                    if ($request->type == 1) {
                        DtrBranch::where('empid', $request->empid)->where('trdate', date('Y-m-d'))->update(['in1' => date('Y-m-d H:i:s'), 'modified' => 1, 'Notes' => 'ePortal Log', 'in1brcode' => $ipv4]);
                    } else if ($request->type == 2) {
                        DtrBranch::where('empid', $request->empid)->where('trdate', date('Y-m-d'))->update(['out1' => date('Y-m-d H:i:s'), 'modified' => 1, 'Notes' => 'ePortal Log', 'out1brcode' => $ipv4]);
                    } else if ($request->type == 3) {
                        DtrBranch::where('empid', $request->empid)->where('trdate', date('Y-m-d'))->update(['in2' => date('Y-m-d H:i:s'), 'modified' => 1, 'Notes' => 'ePortal Log', 'in2brcode' => $ipv4]);
                    } else if ($request->type == 4) {
                        DtrBranch::where('empid', $request->empid)->where('trdate', date('Y-m-d'))->update(['out2' => date('Y-m-d H:i:s'), 'modified' => 1, 'Notes' => 'ePortal Log', 'out2brcode' => $ipv4]);
                    }
                } else {
                    if ($request->type == 1) {
                        DtrBranch::create(['empid' => $request->empid, 'in1' => date('Y-m-d H:i:s'), 'trdate' => date('Y-m-d'), 'timeid' => $server->TimeID, 'modified' => 1, 'Notes' => 'ePortal Click to Log', 'in1brcode' => $ipv4]);
                    } else if ($request->type == 2) {
                        DtrBranch::create(['empid' => $request->empid, 'out1' => date('Y-m-d H:i:s'), 'trdate' => date('Y-m-d'), 'timeid' => $server->TimeID, 'modified' => 1, 'Notes' => 'ePortal Click to Log', 'out1brcode' => $ipv4]);
                    } else if ($request->type == 3) {
                        DtrBranch::create(['empid' => $request->empid, 'in2' => date('Y-m-d H:i:s'), 'trdate' => date('Y-m-d'), 'timeid' => $server->TimeID, 'modified' => 1, 'Notes' => 'ePortal Click to Log', 'in2brcode' => $ipv4]);
                    } else if ($request->type == 4) {
                        DtrBranch::create(['empid' => $request->empid, 'out2' => date('Y-m-d H:i:s'), 'trdate' => date('Y-m-d'), 'timeid' => $server->TimeID, 'modified' => 1, 'Notes' => 'ePortal Click to Log', 'out2brcode' => $ipv4]);
                    }
                }
                return response()->json(['message' => 'Log successful!', 'status' => 201]);
            } else {
                return response()->json(["message" => "Your device's IP address is not registered in your account!", "status" => 200]);
            }
        } catch (Exception $e) {
            return response()->json(['error' => $e, 'status' => 401]);
        }
    }

    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\TimeLogsApplication  $timeLogsApplication
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request)
    {
        //
        $request->validate([
            'emp_id' => 'required',
            'from' => 'required',
            'to' => 'required',
        ]);

        $isFinalized = DB::connection('pis')->table('DtrFinal')->where('empid', $request->emp_id)->whereDate('trdate', '>=', $request->from)->whereDate('trdate', '<=', $request->to)->first();

        if ($isFinalized) {
            $response = [
                'isFinalized' => 1,
                'message' => 'Record already posted',
                'status' => 201
            ];

            return response($response, 200);
        } else {
            $timeLogs = TimeLogsApplication::where('empid', $request->emp_id)->whereDate('trdate', '>=', $request->from)->whereDate('trdate', '<=', $request->to)->orderBy('trdate', "ASC")->get();
            $user = DB::connection('pis')->table('tEmployee')->where('EmpID', $request->emp_id)->first();
            $response = [
                'isFinalized' => 0,
                'message' => 'Time Logs can be extracted',
                'data' => $timeLogs,
                'user' => $user,
                'from' => $request->from,
                'to' => $request->to,
                'status' => 201
            ];

            return response($response, 200);
        }
    }

    public function extract(Request $request)
    {
        $request->validate([
            'emp_id' => 'required',
            'from' => 'required',
            'to' => 'required',
        ]);

        $extracts = DtrFinal::where('empid', $request->emp_id)
            ->whereBetween("trdate", [$request->from, $request->to])
            ->orderBy('trdate')->get();
        $user = Employee::where('EmpID', $request->emp_id)->first();
        $arr = [];

        if (count($extracts) > 0) {
            foreach ($extracts as $extract) {
                $data = (object) ["date" => Carbon::parse($extract->trdate)->format("d - D"), "particular" => "", "in1Loc" => "", "in2Loc" => "", "out1Loc" => "", "out2Loc" => ""];
                $particular = $this->getParticulars($extract);

                $data->in1 = $particular->in1;
                $data->in2 = $particular->in2;
                $data->out1 = $particular->out1;
                $data->out2 = $particular->out2;
                $data->particular = $particular->particular;

                array_push($arr, $data);
            }
        } else {
            $extracts = DtrBranch::where('empid', $request->emp_id)->where(DB::raw('CAST(trdate as DATE)'), '>=', $request->from)->where(DB::raw('CAST(trdate as DATE)'), '<=', $request->to)->orderBy('trdate')->get();
            if (count($extracts) != 0) {
                foreach ($extracts as $extract) {
                    $data = (object) ["date" => Carbon::parse($extract->trdate)->format("d - D"), "particular" => "", "in1Loc" => "", "in2Loc" => "", "out1Loc" => "", "out2Loc" => ""];
                    $particular = $this->getParticulars($extract);
                    $data->in1 = $particular->in1;
                    $data->in2 = $particular->in2;
                    $data->out1 = $particular->out1;
                    $data->out2 = $particular->out2;
                    $data->particular = $particular->particular;
                    $data->in1Loc = $extract->in1Loc ? "[" . substr($extract->in1Loc, 8) : "";
                    $data->in2Loc = $extract->in2Loc ? "[" . substr($extract->in2Loc, 8) : "";
                    $data->out1Loc = $extract->out1Loc ? "[" . substr($extract->out1Loc, 8) : "";
                    $data->out2Loc = $extract->out2Loc ? "[" . substr($extract->out2Loc, 8) : "";
                    array_push($arr, $data);
                }
            }
        }

        return response()->json([
            'isFinalized' => 0,
            'message' => 'Time Logs can be extracted',
            'data' => $arr,
            'user' => $user,
            'from' => $request->from,
            'to' => $request->to,
            'status' => 200
        ]);
    }

    public function getParticulars($extract)
    {
        $data = (object) ["particular" => ""];
        $date = Carbon::parse($extract->trdate)->format("m/d/Y");
        $data->in1 = $extract->in1 ? Carbon::parse($extract->in1)->format("m/d - h:i A") : "";
        $data->in2 = $extract->in2 ? Carbon::parse($extract->in2)->format("m/d - h:i A") : "";
        $data->out1 = $extract->out1 ? Carbon::parse($extract->out1)->format("m/d - h:i A") : "";
        $data->out2 = $extract->out2 ? Carbon::parse($extract->out2)->format("m/d - h:i A") : "";

        if (intval($extract->wfh) != 0) {
            $data->particular .= " WFH";
        }
        if (intval($extract->late) != 0) {
            $data->particular .= " Late:" . intval($extract->late);
        }
        if (intval($extract->ut) != 0) {
            $data->particular .= " UT:" . $extract->ut;
        }
        if (intval($extract->ot) != 0) {
            $data->particular .= " OT:" . $extract->ot;
        }

        $leave = LeaveApplication::select('leavetype', 'NoOfDays')->where('empid', $extract->empid)->whereDate('startdate', $date)->where('FinalStatus', '<=', 1)->first();
        if ($leave) {
            $data->particular .= $leave->NoOfDays == 1 ? " " . $leave->leavetype : " " . $leave->leavetype . ":" . $leave->NoOfDays;
        } else {
            if (intval($extract->absent) != 0 && ($data->out1 == "" || $data->out2 == "")) {
                $data->particular .= intval($extract->absent) == 1 ? " AWOP:" : " AWOP:" . intval($extract->absent);
            }
        }

        if (intval($extract->sus) != 0) {
            $data->particular .= " Suspended";
        }

        if (intval($extract->ob) != 0) {
            $data->particular .= " OB";
        }

        return $data;
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\TimeLogsApplication  $timeLogsApplication
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, TimeLogsApplication $timeLogsApplication)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\TimeLogsApplication  $timeLogsApplication
     * @return \Illuminate\Http\Response
     */
    public function destroy(TimeLogsApplication $timeLogsApplication)
    {
        //
    }
}
