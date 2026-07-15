<?php

namespace App\Http\Controllers;

use App\Models\Leave;
use App\Models\LeaveHistory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaveController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index($emp_id)
    {
        $year = Carbon::now()->format("Y");
        // Current
        $current = Leave::select("vlbalance as vl", "slbalance as sl")->where('Empid', '=', $emp_id)->where("nyear", $year)->first();
        // Previous Year
        $prev = LeaveHistory::select("vlbalance as vl", "slbalance as sl")->where('Empid', '=', $emp_id)->where("nyear", intval($year) - 1)->first();

        return response(["current" => $current, "prev" => $prev], 200);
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
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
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
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
