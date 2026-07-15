<?php

namespace App\Http\Controllers;

use App\Models\OtDetails;
use App\Models\PayslipApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PayslipApplicationController extends Controller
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
     * @param  \App\Models\PayslipApplication  $payslipApplication
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request)
    {
        //
        $request->validate([
            'emp_id' => 'required',
            'month' => 'required',
            'year' => 'required'
        ]);

        $empId = $request->emp_id;
        $payMonth = $request->month;
        $payYear = $request->year;
        $payFreq = $request->payFreq;
        $cutoff = $request->cutOff;
        $type = $request->type;


        $isPosted = DB::connection('pis')->table('tPaySlip')->where('Pmonth', $payMonth)->where('Pyear', $payYear)->where('PayFreq', $payFreq)->where('cutOff', $cutoff)->get();

        if (!empty($isPosted)) {
            if ($type == 'Payroll') {
                if ($payFreq == 'Monthly') {
                    $payMaster = DB::connection('pis')->table('tPayMaster')->where('empid', $empId)->where('pmonth', $payMonth)->where('pyear', $payYear)->first();

                    if (empty($payMaster)) {
                        return response([
                            'message' => "Employee's payslip not yet posted",
                            'status' => 404
                        ], 404);
                    }

                    // Compute total balance pay after deducting ot, ut and lates
                    $payMaster->tbpay = $this->computeTotalBasicPay($payMaster);

                    // Compute sub total contribution
                    $payMaster->subtotalcon = $this->computeContributions($payMaster);

                    // Add SSS Contribution and WISP
                    $payMaster->sss = number_format(intval($payMaster->sssprem) + intval($payMaster->sssmpf), 2);

                    $dailyRate = $payMaster->drate;
                    $levelId = $payMaster->levelid;
                    // $leavesCount = DB::connection('pis')->table('DtrFinal')->where('empid', $empId)->where('pmonth', $payMonth)->where('pyear', $payYear)->sum('vl')->sum('sl');

                    //Leave, UT, Late
                    $leaveCount = DB::connection('pis')->table('DtrFinal')->select(DB::raw('SUM(vl) as vl, SUM(sl) as sl, SUM(pl) as pl, SUM(bl) as bl, SUM(ut)
                    as ut, SUM(late) as late'))->where('empid', $empId)->where('pmonth', $payMonth)->where('pyear', $payYear)->first();

                    $vl = $leaveCount->vl;
                    $sl = $leaveCount->sl;
                    $pl = $leaveCount->pl;
                    $bl = $leaveCount->bl;
                    $ut = $leaveCount->ut;
                    $late = $leaveCount->late;

                    $leaveCount = [
                        'sl' => $sl == 0 ? "0.00" : number_format(floatval($sl), 1) . " day/s",
                        'vl' => $vl == 0 ? "0.00" : number_format(floatval($vl), 1) . " day/s",
                        'pl' => $pl == 0 ? "0.00" : number_format(floatval($pl), 1) . " day/s",
                        'bl' => $bl == 0 ? "0.00" : number_format(floatval($bl), 1) . " day/s",
                        'ut' => $this->computeLateUndertime('ut', $ut, $levelId),
                        'late' => $this->computeLateUndertime('late', $late, $levelId),
                    ];

                    //Insurance
                    $insurance = DB::connection('pis')->table('tInsuranceHist')->where('pmonth', $payMonth)->where('pyear', $payYear)->where('empid', $empId)->get();
                    $insuranceCount = $this->computeInsurance($insurance);

                    //Loans
                    $loan = DB::connection('pis')->table('tLoanHist')->select(DB::raw('tLoanHist.*, tLoan.loandue'))->join('tLoan', 'tLoanHist.LoanID', '=', 'tLoan.LoanID')->where('tLoanHist.EmpID', '=', $empId)->whereNull('tLoanHist.RefNumber')->where('tLoanHist.PYear', $payYear)->where('tLoanHist.PMonth', $payMonth)->orderBy('tLoanHist.Descript')->get();
                    $transformedLoans = $this->computeLoan($loan);
                    $DeductionLoans = $this->computeDeductionLoans($loan);
                    //Advances

                    $advances = DB::connection('pis')->table('tAdvancesHist')->select(DB::raw('tAdvancesHist.*, tAdvances.advdue AS due_amount'))->join('tAdvances', 'tAdvancesHist.AdvId', '=', 'tAdvances.AdvNumber')->whereNull('tAdvancesHist.RefNumber')->where('tAdvancesHist.pmonth', $payMonth)->where('tAdvancesHist.pyear', $payYear)->where('tAdvancesHist.empid', $empId)->get();
                    $transformedAdvances = $this->computeAdvances($advances);

                    //Adjustments
                    $adjustments = DB::connection('pis')->table('tAdjustment')->where('empid', $empId)->where('pmonth', $payMonth)->where('pyear', $payYear)->orderBy('remarks', 'ASC')->get();
                    $transformedAdjustments = $this->computeAdjustments($adjustments);

                    //Overtime and Night Diff
                    $ot = DB::connection('pis')->table('DtrFinal')->select(DB::raw('ot,otcode,trdate,holcode,holhours,nd'))->where('empid', $empId)->where('pmonth', $payMonth)->where('pyear', $payYear)->orderBy('trdate', 'ASC')->get();

                    //548 empid for ot and nd
                    $otNdCount = $this->computeOtNd($ot, $levelId, $dailyRate);
                    $otCount = OtDetails::select('ov_desc', 'total_minutes', 'amount_8')->where('empid', $empId)->where('pmonth', $payMonth)->where('pyear', $payYear)->orderBy('ot_code')->get();

                    // return $otCount;

                    $payMaster = (array)$payMaster;
                    $payMaster['type'] = 'Monthly';
                    $payMaster = (object)$payMaster;

                    $data = [
                        'salary' => $payMaster,
                        'leaves' => $leaveCount,
                        'insurance' => $insuranceCount,
                        'loan' => $transformedLoans,
                        'deducloan' => $DeductionLoans,
                        'advances' => $transformedAdvances,
                        'adjustments' => $transformedAdjustments,
                        'otNd' => $otCount,
                    ];

                    return response($data, 200);
                } else if ($payFreq == 'Semi-Monthly') {
                    $startPeriod = '';
                    $endPeriod = '';
                    $monthNumber = date('n', strtotime($payMonth));
                    $payDay = 0;

                    if ($cutoff == 1) {
                        $payDay = '01';
                    } else {
                        $payDay = '16';
                    }

                    $startPeriod = date('Y-m-d', strtotime($payYear . '-' . $monthNumber . '-' . $payDay));
                    if ($cutoff == 1) {
                        $endPeriod = date('Y-m-d', strtotime($payYear . '-' . $monthNumber . '-15'));
                    } else {
                        $endPeriod = date('Y-m-t', strtotime($payYear . '-' . $monthNumber . '-' . $payDay));
                    }


                    $payMaster = DB::connection('pis')->table('tSMPayMaster')->select(DB::raw('tSMPayMaster.*, tEmployee.levelid, tEmployee.Wname as wname, tEmployee.Division as division, tEmployee.Positn as positn, tEmployee.department as department'))->join('tEmployee', 'tSMPayMaster.empid', '=', 'tEmployee.EmpID')->whereDate('tSMPayMaster.startperiod', $startPeriod)->whereDate('tSMPayMaster.endperiod', $endPeriod)->where('tSMPayMaster.empid', $empId)->first();

                    if (empty($payMaster)) {
                        return response([
                            'message' => "Employee's payslip not yet posted",
                            'status' => 404
                        ], 404);
                    }

                    $dailyRate = $payMaster->drate;
                    $levelId = $payMaster->levelid;
                    // $leavesCount = DB::connection('pis')->table('DtrFinal')->where('empid', $empId)->where('pmonth', $payMonth)->where('pyear', $payYear)->sum('vl')->sum('sl');

                    //Leave, UT, Late
                    $leaveCount = DB::connection('pis')->table('DtrFinal')->select(DB::raw('SUM(vl) as vl, SUM(sl) as sl, SUM(pl) as pl, SUM(bl) as bl, SUM(ut)
                    as ut, SUM(late) as late'))->where('empid', $empId)->whereBetween('trdate', [$startPeriod, $endPeriod])->first();

                    $vl = $leaveCount->vl;
                    $sl = $leaveCount->sl;
                    $pl = $leaveCount->pl;
                    $bl = $leaveCount->bl;
                    $ut = $leaveCount->ut;
                    $late = $leaveCount->late;

                    $leaveCount = [
                        'sl' => $sl == 0 ? "0.00" : number_format(floatval($sl), 1) . " day/s",
                        'vl' => $vl == 0 ? "0.00" : number_format(floatval($vl), 1) . " day/s",
                        'pl' => $pl == 0 ? "0.00" : number_format(floatval($pl), 1) . " day/s",
                        'bl' => $bl == 0 ? "0.00" : number_format(floatval($bl), 1) . " day/s",
                        'ut' => $this->computeLateUndertime('ut', $ut, $levelId),
                        'late' => $this->computeLateUndertime('late', $late, $levelId),
                    ];

                    //Insurance
                    $insurance = DB::connection('pis')->table('tSMInsuranceHist')->where('startperiod', $startPeriod)->where('endperiod', $endPeriod)->where('empid', $empId)->get();
                    $insuranceCount = $this->computeInsurance($insurance);

                    //Loans
                    $loan = DB::connection('pis')->table('tSMLoanHist')->select(DB::raw('tSMLoanHist.LoanPay AS LoanAmt, tSMLoanHist.LoanBal, tLoan.Descript, tSMLoanHist.LoanID'))->join('tLoan', 'tSMLoanHist.LoanID', '=', 'tLoan.LoanID')->where('tSMLoanHist.EmpID', '=', $empId)->whereNull('tSMLoanHist.RefNumber')->where('tSMLoanHist.startperiod', $startPeriod)->where('tSMLoanHist.endperiod', $endPeriod)->orderBy('tSMLoanHist.Descript')->get();

                    $transformedLoans = $this->computeLoan($loan);
                    //Advances

                    $advances = DB::connection('pis')->table('tSMAdvanceHist')->select(DB::raw('tSMAdvanceHist.*, tAdvances.advdue AS due_amount'))->join('tAdvances', 'tSMAdvanceHist.AdvId', '=', 'tAdvances.AdvNumber')->whereNull('tSMAdvanceHist.RefNumber')->where('tSMAdvanceHist.startperiod', $startPeriod)->where('tSMAdvanceHist.endperiod', $endPeriod)->where('tSMAdvanceHist.empid', $empId)->get();
                    $transformedAdvances = $this->computeAdvances($advances);

                    //Adjustments
                    $adjustments = DB::connection('pis')->table('tSMAdj')->where('empid', $empId)->whereBetween('startperiod', [$startPeriod, $endPeriod])->orderBy('remarks', 'ASC')->get();
                    $transformedAdjustments = $this->computeAdjustments($adjustments);

                    //Overtime and Night Diff
                    $ot = DB::connection('pis')->table('DtrFinal')->select(DB::raw('ot,otcode,trdate,holcode,holhours,nd'))->where('empid', $empId)->whereBetween('trdate', [$startPeriod, $endPeriod])->orderBy('trdate', 'ASC')->get();

                    //548 empid for ot and nd
                    $otNdCount = $this->computeOtNd($ot, $levelId, $dailyRate);

                    // $payMaster +=
                    // $payMaster += ['pyear' => $payYear];

                    $payMaster = (array)$payMaster;
                    $payMaster['pmonth'] = $payMonth;
                    $payMaster['pyear'] = $payYear;
                    $payMaster['type'] = 'Semi-Monthly';
                    $payMaster = (object)$payMaster;
                    $data = [
                        'salary' => $payMaster,
                        'leaves' => $leaveCount,
                        'insurance' => $insuranceCount,
                        'loan' => $transformedLoans,
                        'advances' => $transformedAdvances,
                        'adjustments' => $transformedAdjustments,
                        'otNd' => $otNdCount,
                    ];

                    return response($data, 200);
                }
            } else if ($type == 'Allowance') {
                // $asd = date('n', strtotime($payMonth));
                // $monthNumber = intval(str(intval($asd),2,'0',STR_PAD_LEFT));
                // $test = strtoupper(date('F', mktime(0,0,0,$monthNumber, 10)));
                // return [
                //     $monthNumber,
                //     $test
                // ];

                $allowance = DB::connection('pis')->table('tAllowance')->select(DB::raw('tEmployee.wname,tEmployee.positn,tEmployee.department,tEmployee.division,tAllowance.*'))->join('tEmployee', 'tEmployee.EmpID', '=', 'tAllowance.Empid')->where('tAllowance.Empid', $empId)->where('tAllowance.pmonth', $payMonth)->where('tAllowance.pyear', $payYear)->orderBy('tEmployee.Wname', 'ASC')->first();

                if (empty($allowance)) {
                    return response([
                        'message' => "No records found for the month of $payMonth",
                        'status' => 404
                    ], 404);
                }

                $data = [
                    'salary' => [
                        'wname' => trim($allowance->wname),
                        'positn' => trim($allowance->positn),
                        'division' => trim($allowance->division),
                        'department' => trim($allowance->department),
                        'amount' => floatval($allowance->Amount * 2),
                        'pmonth' => $payMonth,
                        'pyear' => $payYear
                    ],
                    'leaves' => [],
                    'insurance' => [],
                    'loan' => [],
                    'advances' => [],
                    'adjustments' => [],
                    'otNd' => [],
                ];

                return response($data, 200);
            } else if ($type == '13th Month') {
                // "SELECT TOP(1) Uniqueid FROM tBonus WHERE pmonth='$PayMonth' AND pyear=$PayYear and spay=1 ";
                $levelId = 0;
                $hasBonus = DB::connection('pis')->table('tBonus')->where('pmonth', $payMonth)->where('pyear', $payYear)->where('spay', 1)->first();

                if ($hasBonus) {
                    $bonus = DB::connection('pis')->table('tBonus')->where('empid', $empId)->where('pmonth', $payMonth)->where('pyear', $payYear)->first();

                    $leaveCount = DB::connection('pis')->table('DtrFinal')->select(DB::raw('SUM(vl) as vl, SUM(sl) as sl, SUM(pl) as pl, SUM(bl) as bl, SUM(ut)
                as ut, SUM(late) as late'))->where('empid', $empId)->where('pmonth', $payMonth)->where('pyear', $payYear)->first();

                    $vl = $leaveCount->vl;
                    $sl = $leaveCount->sl;
                    $pl = $leaveCount->pl;
                    $bl = $leaveCount->bl;
                    $ut = $leaveCount->ut;
                    $late = $leaveCount->late;

                    $leaveCount = [
                        'sl' => $sl == 0 ? "0.00" : number_format(floatval($sl), 1) . " day/s",
                        'vl' => $vl == 0 ? "0.00" : number_format(floatval($vl), 1) . " day/s",
                        'pl' => $pl == 0 ? "0.00" : number_format(floatval($pl), 1) . " day/s",
                        'bl' => $bl == 0 ? "0.00" : number_format(floatval($bl), 1) . " day/s",
                        'ut' => $this->computeLateUndertime('ut', $ut, $levelId),
                        'late' => $this->computeLateUndertime('late', $late, $levelId),
                    ];

                    return [
                        'salary' => $bonus,
                        'leaves' => $leaveCount
                    ];
                } else {
                    $response = [
                        'message' => "No Records",
                        'status' => 404
                    ];
                }
            } else if ($type == 'Bonus') {
                $bonus = DB::connection('pis')->table('tBonus')->where('empid', $empId)->where('pmonth', $payMonth)->where('pyear', $payYear)->where('category', 'BONUS')->first();

                if ($bonus) {
                    $employeeBonus =  DB::connection('pis')->table('tBonus')->where('empid', $empId)->where('pmonth', $payMonth)->where('pyear', $payYear)->where('category', 'BONUS')->first();


                    if ($employeeBonus) {
                        return response(['salary' => $bonus], 200);
                    } else {
                        $response = [
                            'message' => "No Posted Payroll as of yetß",
                            'status' => 404
                        ];
                        return response($response, 404);
                    }
                } else {

                    $response = [
                        'message' => "No Record for the Bonus Month of $payMonth",
                        'status' => 404
                    ];
                    return response($response, 404);
                }
            }
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\PayslipApplication  $payslipApplication
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, PayslipApplication $payslipApplication)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\PayslipApplication  $payslipApplication
     * @return \Illuminate\Http\Response
     */
    public function destroy(PayslipApplication $payslipApplication)
    {
        //
    }

    public function computeLateUndertime($type, $value, $level_id)
    {
        if ($level_id < 3 && $type == 'ut') {
            return 0;
        }
        if ($level_id < 3 && $type == 'late') {
            return 0;
        }
        if ($level_id <= 2 && $type == 'ut') {
            return 0;
        }
        if ($level_id <= 2 && $type == 'late') {
            return 0;
        }

        return $value == 0 ? "0 min/s" : '(' . floatval($value) . ' min/s)';
    }

    public function computeInsurance($array)
    {
        if (empty($array)) return;

        $flGroupAmount = 0;
        $epiLifePlanAmount = 0;
        $epiEstateProtectorPlan = 0;
        $flFlexiLife = 0;
        $epiMemorialPlan = 0;

        foreach ($array as $x) {
            $amount = $x->PremAmt;
            if ($x->InsID == 1) {
                $flGroupAmount = $amount;
            }
            if ($x->InsID == 5) {
                $flGroupAmount = $amount;
            }
            if ($x->InsID == 9) {
                $flGroupAmount = $amount;
            }
            if ($x->InsID == 10) {
                $flGroupAmount = $amount;
            }
            if ($x->InsID == 11) {
                $flGroupAmount = $amount;
            }
        };


        return [
            'flGroup' => $flGroupAmount,
            'epiLifePLan' => $epiLifePlanAmount,
            'epiEstatePlan' => $epiEstateProtectorPlan,
            'flFlexiLife' => $flFlexiLife,
            'epiMemorialPlan' => $epiMemorialPlan
        ];

        // return [
        //     'FLife - Group' => $flGroupAmount,
        //     'EPI - Life Plan' => $epiLifePlanAmount,
        //     'EPI - Estate Protector Plan' => $epiEstateProtectorPlan,
        //     'Fortune Life - FlexiLife Wealth Protector' => $flFlexiLife,
        //     'EPI - Memorial Plan' => $epiMemorialPlan
        // ];

    }

    public function computeOtNd($array, $level_id, $daily_rate)
    {
        if (empty($array)) return;

        $perMinute = round($daily_rate / 480, 2);
        $perHour = round($daily_rate / 8, 2);
        $grandtotal = 0;

        // $totalOtAmountRegular = 0;
        // $totalOtAmountExcess = 0;
        // $totalNightDiffPerDay = 0;
        // $totalHolidayPremiumPerDay = 0;
        // $totalDetailsTotal = 0;

        $newArray =  [];

        foreach ($array as $x) {

            $otMins = intval($x->ot);
            $otCode = intval($x->otcode);
            $holidayCode = intval($x->holcode);
            $holidayHour = intval($x->holhours);
            $ndMins = intval($x->nd);

            $otRate = 1;
            $ndRate = 0.1;
            $plusXsRate = 1;
            $holidayRate = 0;
            $detailsTotal = 0;

            $trDate = date('m/d', strtotime($x->trdate));
            $otDesc = "";
            $otAmountRegular = 0;
            $otAmountExcess = 0;
            $nightDiffPerDay = 0;
            $holidayPremiumPerDay = 0;

            if ($otCode == 0 || $otCode < 0) {
                $otMins = 0;
            }
            if ($otMins < 60) {
                $otMins = 0;
            } else {
                if ($level_id == 3 && $otMins < 180) {
                    $otMins = 0;
                }
            }

            $overtimeDetails = DB::connection('pis')->table('lbOvType')->select(DB::raw('ovrate,ndiff, plusxs, ovdesc'))->where('OvID', $otCode)->first();

            if ($overtimeDetails) {
                $otRate = floatval($overtimeDetails->ovrate) / 100;
                $ndRate = floatval($overtimeDetails->ndiff) / 100;
                $plusXsRate = floatval($overtimeDetails->plusxs) / 100;
                $otDesc = trim($overtimeDetails->ovdesc);
            }

            $holidayDetails = DB::connection('pis')->table('lbOvType')->select(DB::raw('ovrate,ndiff,plusxs,ovdesc'))->where('OvID', $holidayCode)->first();

            if ($holidayDetails) {
                $holidayRate = floatval($holidayDetails->ovrate - 100) / 100;
            }

            if ($level_id <= 3) {
                $otRate = 1;
                $ndRate = .1;
                $plusXsRate = 1;
                $holidayRate = 0;
            }

            if ($otCode > 1) {
                if ($otMins >= 480) {
                    $otRegular = 480;
                    $otExcess = $otMins - 480;

                    $otAmountRegular = round(($otRegular * $perMinute) * $otRate, 2);
                    $otAmountExcess = round((($otRegular * $perMinute) * $otRate) * $plusXsRate, 2);
                } else {
                    if ($otMins > 0) {
                        $otAmountRegular = round(($otMins * $perMinute) * $otRate, 2);
                    }
                }
            } else {
                if ($otCode == 1) {
                    $otAmountRegular = round(($otMins * $perMinute) * $otRate, 2);
                }
            }

            if ($ndMins > 0) {
                $nightDiffPerDay = ($ndMins * $perMinute) * .1;
            } else {
                $nightDiffPerDay = 0;
            }

            if ($holidayHour > 0) {
                if ($holidayHour < 8) {
                    $holidayPremiumPerDay = round(($perHour * $holidayHour) * $holidayRate, 2);
                } else {
                    $holidayPremiumPerDay = round($daily_rate * $holidayRate, 2);
                }
            } else {
                $holidayPremiumPerDay = 0;
            }

            $total = $otAmountRegular + $otAmountExcess + $nightDiffPerDay;
            $grandtotal += floatval($total);

            $transformedData = [
                'trDate' => $trDate,
                'description' => $otDesc,
                'otMins' => number_format($otMins, 0) . ' / mins',
                'otAmountRegular' => number_format($otAmountRegular, 2),
                'otAmountExcess' => number_format($otAmountExcess, 2),
                'otAmountTotal' => number_format($otAmountRegular + $otAmountExcess, 2),
                'nightDiffPerDay' => number_format($nightDiffPerDay, 2),
                'holidayPremiumPerDay' => $holidayPremiumPerDay,
                'total' => $total,
                'gtotal' => $grandtotal
            ];

            if ($otCode != 0) {
                array_push($newArray, $transformedData);
            }
        }

        return $newArray;
    }

    public function computeAdvances($array)
    {
        if (empty($array)) return;

        $newArray = [];
        foreach ($array as $x) {
            $balAd = floatval($x->advbal);
            $payAd = floatval($x->advdue);

            $newData = [
                'description' => strtoupper(trim($x->descript)),
                'advAmount' => number_format(floatval($x->advdue), 2),
                'balanceAmount' => number_format($balAd - $payAd, 2)
            ];

            array_push($newArray, $newData);
        }

        return $newArray;
    }

    public function computeLoan($array)
    {
        if (empty($array)) return;

        $newArray = [];
        foreach ($array as $x) {
            $description = strtoupper(trim($x->Descript));
            if (substr($description, 0, 3) == 'KTF') {
                $description = 'Loan ID: ' . $x->LoanID;
            }
            $loanAmount = floatval($x->LoanAmt);
            $loanBalance = floatval($x->LoanBal);
            $total = number_format($loanBalance - $loanAmount, 2);

            $data = [
                'description' => $description,
                'loanAmount' => number_format($loanAmount),
                'loanTotal' => $total
            ];

            array_push($newArray, $data);
        }

        return $newArray;
    }


    public function computeAdjustments($array)
    {
        if (empty($array)) return;

        $newArray = [];
        foreach ($array as $x) {

            $data = [
                'description' => substr(trim($x->descript), 0, 10),
                'remarks' => substr(trim($x->remarks), 0, 10),
                'amount' => floatval($x->amt)
            ];

            array_push($newArray, $data);
        }

        return $newArray;
    }

    public function computeTotalBasicPay($obj)
    {
        if (!$obj) return;

        $ut = intval($obj->ut);
        $absent = intval($obj->absent);
        $late = intval($obj->late);
        $bpay = intval($obj->bpay);

        $tbpay = $bpay - $ut - $absent - $late;

        return $tbpay != 0 ? number_format(floatval($tbpay), 2) : "0.00";
    }

    public function computeContributions($obj)
    {
        if (!$obj) return;

        $wtax = intval($obj->wtax);
        $sssprem = intval($obj->sssprem);
        $sssmpf = intval($obj->sssmpf);
        $pagprem = intval($obj->pagprem);
        $phealth = intval($obj->phealth);
        $cfund = intval($obj->cfund);

        $subtotalcon = $wtax + $sssprem + $pagprem + $phealth + $cfund + $sssmpf;

        return $subtotalcon != 0 ? $subtotalcon : "0.00";
    }

    public function computeDeductionLoans($array)
    {
        if (empty($array)) return;

        $sss = $pagibig = $ktf = $advances = $deducloans = 0;

        foreach ($array as $x) {
            $description = strtoupper(trim($x->Descript));
            $sub = substr($description, 0, 3);
            $amnt = $x->LoanAmt;

            if ($sub == 'SSS') {
                $sss += $amnt;
                $deducloans += $amnt;
            } else if ($sub == 'PAG-IBIG') {
                $pagibig += $amnt;
                $deducloans += $amnt;
            } else if ($sub == 'KTF') {
                $advances += $amnt;
                $deducloans += $amnt;
            }
        }

        $sss = $sss != 0 ? $sss : '0.00';
        $ktf = $ktf != 0 ? $ktf : '0.00';
        $pagibig = $pagibig != 0 ? $pagibig : '0.00';
        $advances = $advances != 0 ? $advances : '0.00';
        $deducloans = $deducloans != 0 ? $deducloans : '0.00';

        $newArray = ['SSS' => $sss, 'ktf' => $ktf, 'pagibig' => $pagibig, 'advances' => $advances, 'deducloans' => $deducloans];

        return $newArray;
    }
}
