<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use Carbon\Carbon;
use Illuminate\Http\Request;

class QuoteController extends Controller
{

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $now = Carbon::now();

        $quote = Quote::where("datetagged", (clone $now)->format("Y-m-d"))->first();

        if ($quote) {
            $quote->expires_at = (clone $now)->addDay()->format("Y-m-d");
            return response()->json($quote);
        } else {
            $rnd = 1;
            $condition = true;
            $query = Quote::where("tagged", 0)->whereNull("datetagged")->first();

            if (!$query) {
                Quote::where("tagged", 0)->update([
                    "datetagged" => null
                ]);
            }

            while ($condition) {
                $rnd = rand(1, 2000);
                $query = Quote::where("uid", $rnd)->where("tagged", 0)->whereNull("datetagged")->first();

                if ($query) {
                    $query->update([
                        "tagged" => 1,
                        "datetagged" => $now
                    ]);
                    $condition = false;
                }
            }

            $quote->expires_at = (clone $now)->addDay()->format("Y-m-d");
            return response()->json($quote);
        }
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
     * @param  \App\Models\Quote  $quote
     * @return \Illuminate\Http\Response
     */
    public function show(Quote $quote)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Quote  $quote
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Quote $quote)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Quote  $quote
     * @return \Illuminate\Http\Response
     */
    public function destroy(Quote $quote)
    {
        //
    }
}
