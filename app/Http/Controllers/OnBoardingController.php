<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Onboarding;
use Exception;
use Illuminate\Http\Request;

class OnBoardingController extends Controller
{
    public function show($empid)
    {
        return Onboarding::where("empid", $empid)->first();
    }
    public function updateOnboarding(Request $request)
    {
        $request->validate([
            "type" => "required",
            "empid" => "required"
        ]);

        try {
            if ($request->type === "home") {
                Onboarding::where("empid", $request->empid)->update([
                    "home" => 1
                ]);
            } else if ($request->type === "application") {
                Onboarding::where("empid", $request->empid)->update([
                    "application" => 1
                ]);
            } else if ($request->type === "admin") {
                Onboarding::where("empid", $request->empid)->update([
                    "admin" => 1
                ]);
            }
            return response()->json(["message" => "Tour Finished!", "status" => 201]);
        } catch (Exception $e) {
            return response()->json(["Error" => "Error: " . $e, "status" => 404]);
        }
    }
}
