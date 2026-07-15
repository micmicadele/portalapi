<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helper\TransactionHistoryCtrl;
use App\Models\Department;
use App\Models\Employee;
use App\Models\TRDetails;
use App\Models\VehicleRequest;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class VehicleRequestController extends Controller
{
    public function index()
    {
        //
    }

    public function store(Request $request)
    {
        date_default_timezone_set("Asia/Hong_Kong");

        try {
            DB::transaction(function () use ($request) {
                if ($request->TRid) {
                    VehicleRequest::where('TrId', $request->$request->TRid)
                        ->update([
                            'brcode' => $request->brcode,
                            'trdate' => $request->dateNow,
                            'destination' => $request->destination,
                            'purpose' => $request->purpose,
                            'passenger' => $request->passenger,
                            'traveldate' => $request->trdate,
                            'regBy' => $request->requester,
                            'receivedBy' => $request->receiver,
                            'deptHead' => $request->depthead,
                            'Division' => $request->brcode,
                            'department' => $request->department,
                            "driver" => $request->driver,
                        ]);
                } else {
                    VehicleRequest::create([
                        'brcode' => $request->brcode,
                        'trdate' => $request->dateNow,
                        'destination' => $request->destination,
                        'purpose' => $request->purpose,
                        'passenger' => $request->passenger,
                        'Division' => $request->brcode,
                        'department' => $request->department,
                        'traveldate' => Carbon::parse($request->trDate),
                        'reqBy' => $request->requester,
                        'receivedBy' => $request->approver,
                        'deptHead' => $request->depthead,
                        'isCancelled' => 0,
                        'posted' => 0,
                        'TOStatus' => 'Pending',
                        'tonumber' => null,
                        "driver" => $request->driver,
                    ]);
                }

                $vehiclerequest = VehicleRequest::select("TRid")->orderByDesc("TRid")->first();

                $history_data = (object) [
                    'program_name' => 'eSuite',
                    'action_type' => 'Filed Travel Request record # ' . $vehiclerequest?->TRid,
                    'UserID' => $request->empid,
                    'employee' => $request->empid
                ];

                app(TransactionHistoryCtrl::class)->record($history_data);
            });
        } catch (Exception $e) {
            return response()->json(["message" => "Insert failed: " . $e->getMessage(), "error" => "Error on VehicleController.", "status" => 401]);
        }

        return response()->json(['message' => 'Success', 'status' => 201]);
    }

    public function update(Request $request)
    {
        date_default_timezone_set("Asia/Hong_Kong");

        $rules = [
            'approver' => 'required|string|max:255',
            'brcode' => 'required|string|max:255',
            'dateNow' => 'required',
            'department' => 'required|string|max:3',
            'depthead' => 'required|string|max:255',
            'destination' => 'required|string|max:255',
            'passenger' => 'required|string|max:255',
            'purpose' => 'required|string|max:255',
            'requester' => 'required|string|max:255',
            'trDate' => 'required',
        ];

        $validate = Validator::make($request->all(), $rules);

        if ($validate->fails()) {
            return response()->json(['message' => $validate->errors()->first()], 400);
        }

        try {
            DB::transaction(function () use ($request) {
                VehicleRequest::where('TrId', $request->id)
                    ->update([
                        'brcode' => $request->brcode,
                        'trdate' => $request->dateNow,
                        'destination' => $request->destination,
                        'purpose' => $request->purpose,
                        'passenger' => $request->passenger,
                        'traveldate' => $request->trdate,
                        'regBy' => $request->requester,
                        'receivedBy' => $request->receiver,
                        'deptHead' => $request->depthead,
                        'division' => $request->destination,
                    ]);
            });
        } catch (Exception $e) {
            return response()->json(["message" => "Error: " . $e->getMessage(), 400]);
        }

        return response()->json(['message' => 'Success', 200]);
    }

    public function destroy()
    {
        //
    }

    public function getRequest($id)
    {
        try {
            $trdetails = VehicleRequest::select("trdate as dateNow", 'TRid', 'purpose', 'passenger', 'department', 'destination', "traveldate as trDate", 'reqBy as requester', 'deptHead as depthead', 'receivedBy as approver', 'BrLoc', 'BrAddress', 'Company', "driver", "tTRdetails.brcode")
                ->join('pis.dbo.lbbranch', 'lbbranch.brcode', '=', 'tTRdetails.brcode')
                ->where('TRid', $id)
                ->first();

            return response()->json($trdetails, 200);
        } catch (Exception $e) {
            return response()->json(["message" => "Error: " . $e->getMessage(), 400]);
        }
    }

    public function show()
    {
        try {
            $trdetails = TRDetails::select('TRid as tr_number', 'trdate as date_filed', 'destination', 'purpose', 'traveldate as travel_date')
                ->get();

            if ($trdetails) {
                return response()->json($trdetails);
            }

            return response()->json(["message" => "No data found.", 401]);
        } catch (Exception $e) {
            return response()->json(["message" => "Error: " . $e->getMessage(), 400]);
        }
    }

    public function getDepartment()
    {
        try {
            $dept = Department::all();
            return response()->json($dept);
        } catch (Exception $e) {
            return response()->json(["message" => "Error: " . $e->getMessage(), 400]);
        }
    }

    public function getDrivers()
    {
        // return "as";
        return response()->json(Employee::selectRaw("empid, concat(Fname,' ',LEFT(Mname, 1),'. ',Lname) as wname, mobile")
            ->where("eRem", "Active")
            ->whereRaw("positn LIKE '%DRIVER%'")
            ->orderBy("wname")
            ->get());
    }
}
