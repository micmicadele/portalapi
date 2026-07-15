<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BannerController extends Controller
{
    public function index($emp_id)
    {
        $user = User::select(DB::raw('DATEDIFF(DAY, CONVERT(date,dHired), GETDATE()) as duration_date, w_message, EmpID'))
            ->where([
                ['duration_date', '<=', 15],
                ['w_message', null],
                ['EmpID', $emp_id]
            ])
            ->orWhere([
                ['duration_date', '<=', 15],
                ['w_message', 1],
                ['EmpID', $emp_id]
            ])
            ->first();

        if ($user) {
            return response($user, 200);
        } else {
            return response(['message' => 'Old User']);
        }
    }
}
