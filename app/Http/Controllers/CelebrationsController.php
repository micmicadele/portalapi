<?php

namespace App\Http\Controllers;

use App\Models\Celebration;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CelebrationsController extends Controller
{
    //
    public function index()
    {
        // the 7 days around today as MM-dd, so it also works across New Year
        $window_days = [];
        for ($i = -3; $i <= 3; $i++) {
            $window_days[] = date('m-d', strtotime(($i >= 0 ? '+' : '') . $i . ' day'));
        }
        $current_year = date('Y');
        $month = date('m');

        $birthdays = User::select('EmpID', DB::raw("CONCAT(fname,' ',lname) As name"), 'Sex', 'DOB', 'Department', 'Positn')
            ->where('eRem', '=', 'Active')
            ->whereIn(DB::raw("FORMAT(dob, 'MM-dd')"), $window_days)
            ->orderBy('DOB', 'desc')->get();


        $service_anniv = User::select('EmpID', DB::raw("CONCAT(fname,' ',lname) As name"), 'Sex', 'dHired', 'Department', 'Positn')
            ->where('eRem', '=', 'Active')
            ->whereIn(DB::raw("FORMAT(dHired, 'MM-dd')"), $window_days)
            ->where('YearsinService', '!=', 0)
            ->orderBy('dHired', 'desc')->get();

        $bdays = array();
        $service = array();

        foreach ($birthdays as $bd) {
            $data = array(
                'EmpID' => $bd->EmpID,
                'Date' => date($current_year . '-m-d', strtotime($bd->DOB)),
                'Department' => $bd->Department,
                'Position' => $bd->Positn,
                'name' => $bd->name,
                'type' => 'Birthday',
                'Sex' => $bd->Sex,
            );

            array_push($bdays, $data);
        }

        foreach ($service_anniv as $serve) {
            $data = array(
                'EmpID' => $serve->EmpID,
                'Date' => date($current_year . '-m-d', strtotime($serve->dHired)),
                'Department' => $serve->Department,
                'Position' => $serve->Positn,
                'name' => $serve->name,
                'type' => 'Service-Anniversary',
                'Sex' => $serve->Sex,
            );

            array_push($bdays, $data);
        }

        $data = array_merge($bdays, $service);

        usort($data, function ($a, $b) {
            return strtotime($a['Date']) - strtotime($b['Date']);
        });

        return response($data, 200);
    }

    public function postMessage(Request $request)
    {
        $today = date('Y-m-d');

        $create = Celebration::create([
            'msg_type' => $request->msg_type,
            'msg' => $request->message,
            'msg_to' => $request->empID,
            'msg_from' => $request->sessionID,
            'date_posted' => $today,
            'seen' => 0
        ]);

        $response = [
            'message' => 'Post has been created successfully',
            'status' => 201,
        ];

        if ($create) {
            return response($response, 201);
        } else {
            return response($create->error(), 400);
        }
    }

    public function viewMessage($emp_id)
    {
        $currentYear = date('Y');

        $message = Celebration::select(
            "tEmployee.EmpID as empid",
            DB::raw("CONCAT(tEmployee.Fname, ' ', tEmployee.Lname) as sender_name"),
            "tbl_Celebration.msg_type",
            "tbl_Celebration.msg",
            DB::raw("FORMAT(date_posted,'MMMM dd, yyyy') as posted")
        )
            ->leftJoin("tEmployee", "tbl_Celebration.msg_from", "=", "tEmployee.EmpID")
            ->where([
                [DB::raw("YEAR(date_posted)"), '=', $currentYear],
                ['msg_to', $emp_id]
            ])
            ->orderBy('date_posted', 'desc')
            ->get();

        return response()->json($message, 200);
    }
}
