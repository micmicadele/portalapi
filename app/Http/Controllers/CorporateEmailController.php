<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;

class CorporateEmailController extends Controller
{
    public function index()
    {
        return response()->json(
            Employee::select("division", "wname", "positn", "department", "payco", "corp_email")
                ->whereNotNull("corp_email")
                ->where("eRem", "Active")
                ->orderBy("division")
                ->orderBy("wname")
                ->get()
        );
    }
}
