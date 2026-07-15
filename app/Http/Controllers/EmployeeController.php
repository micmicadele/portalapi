<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use App\Http\Controllers\WfhApplicationController;
use App\Models\Branch;
use App\Models\LBTUsers;

class EmployeeController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return response()->json(Employee::where('eRem', 'active')->orderBy('Lname')->get());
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
            'Lname' => 'required',
            'Fname' => 'required',
        ]);



        return Employee::create($request->all());
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        return response()->json(Employee::find($id));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $employee = Employee::find($id);
        $employee->update($request->all());
        return $employee;
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        return Employee::destroy($id);
    }


    /**
     * Remove the specified resource from storage.
     *
     * @param  str $Fname
     * @return \Illuminate\Http\Response
     */

    public function getBranches()
    {
        return DB::connection('pis')->table('lbDivision')->where('branch', 1)->orderBy('Division', 'ASC')->get();
    }

    public function getBranch($userid)
    {
        $user = Employee::where("EmpID", $userid)->first();
        return Branch::where("BrLoc", $user->Division)->first();
    }

    public function getEmployeeInfo($empid)
    {
        return Employee::where("EmpID", $empid)->first();
    }

    public function search($Fname)
    {
        return Employee::where('Fname', 'like', '%' . $Fname . '%')->get();
    }


    public function getApprover($id)
    {
        $approvers = LBTUsers::where('EmpId', $id)->first();

        $approverid = null;
        if ($approvers->Supervisor && $approvers->Supervisor > 0) $approverid = $approvers->Supervisor;
        else if ($approvers->Manager && $approvers->Manager > 0) $approverid = $approvers->Manager;
        else if ($approvers->Executive1 && $approvers->Executive1 > 0) $approverid = $approvers->Executive1;
        else if ($approvers->Executive2 && $approvers->Executive2 > 0) $approverid = $approvers->Executive2;
        else if ($approvers->Executive3 && $approvers->Executive3 > 0) $approverid = $approvers->Executive3;
        $approverName = Employee::where('EmpID', $approverid)->first();

        $response = [
            'approver_id' => $approverid,
            'name' => trim($approverName->Wname),
            'status' => 200,
        ];

        return response($response, 200);
    }

    public function approverRemarks($status, $approver_id)
    {
        date_default_timezone_set('Asia/Singapore');

        $approverInfo = Employee::where('EmpID', $approver_id)->first();

        $currentDate = date('Y/m/d');
        $currentTIme = date('h:i a');
        $currentDateTime = date('M d, Y', strtotime($currentDate)) . ' on ' . $currentTIme;
        $remarks = '';
        if ($status == 1) {
            $remarks = "Approved by {$approverInfo->Lname}, {$approverInfo->Fname} {$currentDateTime}";
        } else if ($status == 2) {
            $remarks = "Disapproved by {$approverInfo->Lname}, {$approverInfo->Fname} {$currentDateTime}";
        }

        return $remarks;
    }

    public function checkIsLastApprover($emp_id, $approver_id)
    {
        $approver = LBTUsers::where('EmpId', $emp_id)->first();

        $isLastApprover = 0;
        if ($approver->Supervisor == $approver_id) {
            if ($approver->Manager == 0) {
                $isLastApprover = 1;
            }
        } else if ($approver->Manager == $approver_id) {
            if ($approver->Executive1 == 0) {
                $isLastApprover = 1;
            }
        } else if ($approver->Executive1 == $approver_id) {
            if ($approver->Executive2 == 0) {
                $isLastApprover = 1;
            }
        } else if ($approver->Executive2 == $approver_id) {
            if ($approver->Executive3 == 0) {
                $isLastApprover = 1;
            }
        } else if ($approver->Executive3 == $approver_id) {
            $isLastApprover = 1;
        }

        return $isLastApprover;
    }

    public function getNextApprover($emp_id, $approver_id)
    {
        $approver = LBTUsers::where('EmpId', $emp_id)->first();

        $next_approver_id = '';
        if ($approver->Supervisor == $approver_id) {
            $next_approver_id = $approver->Manager;
        } else if ($approver->Manager == $approver_id) {
            $next_approver_id = $approver->Executive1;
        } else if ($approver->Executive1 == $approver_id) {
            $next_approver_id = $approver->Executive2;
        } else if ($approver->Executive2 == $approver_id) {
            $next_approver_id = $approver->Executive3;
        }

        return $next_approver_id;
    }
}
