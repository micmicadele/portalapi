<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EternaController extends Controller
{
    public function getEternaCount(Request $empid)
    {
        $empid = $empid->empid;
        try {
            $count = DB::connection('eterna')->table('users')
                ->join('notifications', 'users.id', '=', 'notifications.user_id')
                ->join('admin_employees', 'users.emp_id', '=', 'admin_employees.emp_id')
                ->where('users.emp_id', $empid)
                ->where('notifications.is_read', 0)
                ->count();
        } catch (\Throwable $e) {
            \Log::warning('Eterna count unavailable: ' . $e->getMessage());
            $count = 0;
        }

        return response()->json(['count' => $count]);
    }
}
