<?php

namespace App\Http\Controllers\Helper;

use App\Http\Controllers\Controller;
use App\Models\RetroactiveDates;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;

class RetroactiveDatesCtrl extends Controller
{
    public function fetchRetroactiveDates()
    {
        $now = Carbon::now()->format("Y-m-d");
        $data = RetroactiveDates::select("date_from", "date_to")->where("status", 0)->whereDate("until", ">", $now)->get();

        if (!isset($data) || count($data) <= 0) return [];
        $dates_included = [];

        foreach ($data as $info) {
            // Skip dates that includes null or no value
            if (!isset($info?->date_from) || !isset($info?->date_to) || $info?->date_from == "" || $info?->date_to == "") continue;

            $from = Carbon::parse($info->date_from);
            $to = Carbon::parse($info->date_to);

            $dates = CarbonPeriod::create($from, $to);

            /** @var \Carbon\CarbonInterface[] $dates */
            $dates_included = collect($dates_included)
                ->merge(collect($dates)
                    ->map(fn($date) => $date->format('Y-m-d'))
                    ->toArray())
                ->unique()
                ->sort()
                ->values()
                ->toArray();
        }

        return $dates_included;
    }

    public function checkIfDateincluded(Request $request)
    {
        $included_dates = $this->fetchRetroactiveDates();

        if (count($included_dates) <= 0) return 0;

        $from = Carbon::parse($request->date_from);
        $to = isset($request->date_to) || $request->date_to == "" ? Carbon::parse($request->date_to) : Carbon::parse($request->date_from);
        $date_range = CarbonPeriod::create($from, $to);

        foreach ($date_range as $date) {
            if (in_array($date->format("Y-m-d"), $included_dates)) return 1;
        }

        return 0;
    }
}
