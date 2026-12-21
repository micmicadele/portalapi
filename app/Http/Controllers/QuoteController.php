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
        $today = $now->format("Y-m-d");
        $expires = (clone $now)->addDay()->format("Y-m-d");

        $quote = Quote::where("datetagged", $today)->first();

        if (!$quote) {
        $available = Quote::where('tagged', 0)->whereNull('datetagged');

            if (!$available->exists()) {
                // every quote was used, start over
                Quote::query()->update(['tagged' => 0, 'datetagged' => null]);
            }

            $quote = Quote::where('tagged', 0)->whereNull('datetagged')->inRandomOrder()->first();

            if ($quote) {
                $quote->update(['tagged' => 1, 'datetagged' => $now]);
            }
        }

        if (!$quote) {
            return response()->json(['qtext' => '', 'qauthor' => '', 'expires_at' => $expires]);
        }

        $quote->expires_at = $expires;
        return response()->json($quote);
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
