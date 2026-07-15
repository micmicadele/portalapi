<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\HistoryAction;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HistoryActionController extends Controller
{
    public function store(Request $request)
    {
        try {
            DB::beginTransaction();
            $timestamp = Carbon::now()->format("Y-m-d H:i:s.v");
            $now = Carbon::now()->format("Y-m-d");
            HistoryAction::create($request->all() + ["dateandtime" => $timestamp, "transaction" => $now]);
            DB::commit();

            return response()->json(["message" => "Successfully created!"], 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(["message" => $e->getMessage()], 400);
        }
    }
}
