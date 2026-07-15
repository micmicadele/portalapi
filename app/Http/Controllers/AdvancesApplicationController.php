<?php

namespace App\Http\Controllers;

use App\Models\AdvancesApplication;
use App\Models\Branch;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdvancesApplicationController extends Controller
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
    }
    public function getEmployeeDetail($empid)
    {
        return Employee::select('Wname', 'Division', 'PayFreq')->where('EmpID', $empid)->first();
    }

    public function getBranchDetails($Division)
    {
        return Branch::select('BusName', 'BrAddress')->where('BrLoc', $Division)->first();
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\AdvancesApplication  $advancesApplication
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
        return AdvancesApplication::where('empid', $id)->where("Done", 0)->orderBy('done')->orderBy('advdate', 'DESC')->get();
    }

    public function getPrintData(Request $request)
    {
        $empid = $request->empid;
        $advnum = $request->advnum;

        // Employee Details
        $employee = $this->getEmployeeDetail($empid);

        // Branch Details
        $branch = $this->getBranchDetails($employee->Division);

        $advances = [];

        $AdvHead = AdvancesApplication::select('AdvNumber', 'advdue', 'advBal', 'advdate', 'advamount', 'advdesc', 'refno')
            ->where([
                ['empid', $empid],
                ['AdvNumber', $advnum]
            ])
            ->first();

        if (!$AdvHead) {
            return response()->json(['message' => 'Data not found!'], 201);
        }

        $AdvBody = DB::connection('pis')->table('tAdvancesHist')->selectRaw("descript, pmonth, pyear, reference=LTRIM(RTRIM(RefName+' - '+RefNumber)), (advdue) as balAmt, (advbal) as endBal")
            ->where([
                ['empid', $empid],
                ['advid', $advnum]
            ])
            ->orderBy("AdvNumber")
            ->get();

        if (count($AdvBody) == 0) {
            $AdvBody = DB::connection('pis')->table('tSMAdvanceHist')->selectRaw("descript, (endperiod) as PMonth, reference=LTRIM(RTRIM(RefName+' - '+RefNumber)), (advpay) as balAmt, (advbal) as advbal")
                ->where([
                    ['empid', $empid],
                    ['AdvNumber', $advnum]
                ])
                ->orderBy("AdvNumber")
                ->get();

            if (count($AdvBody) == 0) {
                return response()->json(['message' => 'Data not found!'], 201);
            }
        }
        $endbal = $AdvHead->advamount;
        array_push($advances, ["AdvDate" => date("F d, Y", strtotime($AdvHead->advdate)), "references" => "Beginning Balance", "BalAmt" => "", "Principal" => "", "Interest" => "", "EndBal" => $endbal]);

        for ($i = 0; $i < count($AdvBody); $i++) {
            $body = $AdvBody[$i];
            $endbal -= $body->balAmt;
            array_push($advances, ["AdvDate" => date("F d, Y", strtotime($AdvHead->advdate)), "references" => $body->reference == null ? 'Payroll' : $body->reference, "BalAmt" => number_format($body->balAmt, 2), "Principal" => "0.00", "Interest" => "0.00", "EndBal" => $endbal]);
        }

        if (count($advances) != 0) {
            return response()->json(['list' => $advances, 'other' => ['BusName' => $branch->BusName, 'BrAddress' => $branch->BrAddress, 'AdvNum' => $advnum, 'empname' => trim($employee->Wname), 'empid' => $empid, 'payfreq' => $employee->PayFreq, 'AdvDesc' => trim($AdvHead->advdesc), 'AdvDate' => date("F d, Y", strtotime($AdvHead->advdate)), 'AdvAmount' => number_format($AdvHead->advamount, 2), 'AdvDue' => number_format($AdvHead->advdue, 2), 'RefNo' => trim($AdvHead->refno)]]);
        } else {
            return response()->json(['message' => 'No Data Found!'], 201);
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\AdvancesApplication  $advancesApplication
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, AdvancesApplication $advancesApplication)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\AdvancesApplication  $advancesApplication
     * @return \Illuminate\Http\Response
     */
    public function destroy(AdvancesApplication $advancesApplication)
    {
        //
    }
}
