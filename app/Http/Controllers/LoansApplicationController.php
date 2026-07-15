<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Employee;
use App\Models\LoansApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoansApplicationController extends Controller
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

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\LoansApplication  $loansApplication
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        return LoansApplication::where('EmpID', $id)->whereRaw("COALESCE(Done,0) = 0")->orderBy('Done')->orderBy('LDate', 'DESC')->get();
    }

    public function getEmployeeDetail($empid)
    {
        return Employee::select('Wname', 'Division', 'PayFreq')->where('EmpID', $empid)->first();
    }

    public function getBranchDetails($Division)
    {
        return Branch::select('BusName', 'BrAddress')->where('BrLoc', $Division)->first();
    }

    public function getPrintData($empid, $loanid)
    {
        $employee = $this->getEmployeeDetail($empid);
        $branch = $this->getBranchDetails($employee->Division);

        $loans = [];

        $loan = LoansApplication::select('LoanDue', 'LoanBal', 'LDate', DB::raw('(LoanAmt) as totalln'), 'Terms', 'Descript', 'RefNo', 'IntBal')
            ->where([
                ['empid', $empid],
                ['LoanID', $loanid]
            ])
            ->first();

        $Descript = trim($loan->Descript);
        $LDate = date("F d, Y", strtotime($loan->LDate));
        $totalln = floatval($loan->totalln);
        $Terms = trim($loan->Terms);
        $LoanDue = floatval($loan->LoanDue);
        $RefNo = trim($loan->RefNo);
        $IntBal = trim($loan->IntBal);

        $interest = $IntBal - $totalln;

        if ($interest == -$IntBal) {
            $interest = 0;
        } else {
            $interest;
        }

        if ($IntBal > 0) {
            $LoanAmt = $IntBal;
        }

        array_push($loans, ["RefDate" => $LDate, "reference" => "Beginning Balance", "balAmt" => "0.00", "Principal" => "0.00", "Interest" => number_format($interest, 2), "endBal" => $LoanAmt]);

        $query = DB::connection('pis')->table('tSMLoanHist')
            ->select('Descript', DB::raw('(endperiod) as PayMonth'), 'RefDate', DB::raw("LTRIM(RTRIM(RefName+' - '+RefNumber)) as reference"), DB::raw('(LoanPay) as balAmt'), 'Principal', 'Interest', DB::raw('(LoanBal) as endBal'), 'Remarks')
            ->where([
                ['EmpID', $empid],
                ['LoanID', $loanid]
            ])
            ->orderBy('endperiod')
            ->get();

        if (count($query) != 0) {
            foreach ($query as $loandetail) {
                if (date("Y-m-d", strtotime($loandetail->PayMonth)) <= '2023-02-28') {
                    $days = 5;
                    $PMonth = date("F d, Y", strtotime($loandetail->PayMonth));
                    $date = date("F d, Y", strtotime("+" . $days . " days", strtotime($PMonth)));
                } else {
                    $PMonth = date("F d, Y", strtotime($loandetail->PayMonth));
                    $date = date("F d, Y", strtotime($PMonth));
                }

                $RefDate = date("F d, Y", strtotime($loandetail->RefDate));
                if ($RefDate == 'January 01, 1970') {
                    $RefDate = $date;
                }

                $reference = trim($loandetail->Remarks);
                if ($reference == '') {
                    $reference = 'Payroll';
                }
                $balAmt = floatval($loandetail->balAmt);

                $NewEndBal = floatval($LoanAmt - $balAmt);

                $LoanAmt = $NewEndBal;

                array_push($loans, ["RefDate" => trim($RefDate), "reference" => trim($reference), "balAmt" => number_format(floatval($balAmt), 2), "Principal" => "0.00", "Interest" => "0.00", "endBal" => $NewEndBal]);
            }
        }

        $query1 = DB::connection('pis')->table('tLoanHist')->select('Descript', 'PMonth', 'PYear', 'RefDate', DB::raw("LTRIM(RTRIM(RefName+' - '+RefNumber)) as reference"), DB::raw('(LoanAmt) as balAmt'), 'Principal', 'Interest', DB::raw('(LoanBal) as endBal'), 'Remarks')
            ->where([
                ['empid', $empid],
                ['LoanID', $loanid]
            ])
            ->orderBy('LHistID')
            ->get();

        if (count($query1) != 0) {
            foreach ($query1 as $loandetails) {
                $PMonth = trim($loandetails->PMonth);
                $PYear = intval($loandetails->PYear);
                $RefDate = date("F d, Y", strtotime($loandetails->RefDate));
                $date = date("F d, Y", strtotime($PMonth . ' ' . $PYear));
                if ($RefDate == 'January 01, 1970') {
                    $RefDate = $date;
                }
                $reference = trim($loandetails->Remarks);
                if ($reference == '') {
                    $reference = 'Payroll';
                }
                $balAmt = floatval($loandetails->balAmt);
                $NewEndBal = floatval($LoanAmt - $balAmt);

                $LoanAmt = $NewEndBal;

                array_push($loans, ["RefDate" => trim($RefDate), "reference" => trim($reference), "balAmt" => number_format(floatval($balAmt), 2), "Principal" => "0.00", "Interest" => "0.00", "endBal" => $NewEndBal]);
            }
        }

        if (count($loans) != 0) {
            return response()->json(['list' => $loans, 'other' => ['BusName' => $branch->BusName, 'BrAddress' => $branch->BrAddress, 'LoanID' => $loanid, 'empname' => $employee->Wname, 'empid' => $empid, 'payfreq' => $employee->PayFreq, 'Descript' => $Descript, 'LDate' => $LDate, 'totalln' => number_format($totalln, 2), 'interest' => number_format($interest, 2), 'Terms' => $Terms, 'LoanDue' => number_format($LoanDue, 2), 'RefNo' => $RefNo]]);
        } else {
            return response()->json(['message' => 'No Data Found!']);
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\LoansApplication  $loansApplication
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, LoansApplication $loansApplication)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\LoansApplication  $loansApplication
     * @return \Illuminate\Http\Response
     */
    public function destroy(LoansApplication $loansApplication)
    {
        //
    }
}
