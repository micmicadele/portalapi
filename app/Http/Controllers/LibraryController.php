<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Holidays;
use App\Models\TimeSched;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LibraryController extends Controller
{
    public function fetchNonDrivers()
    {
        return Employee::selectRaw("empid, concat(Fname,' ',LEFT(Mname, 1),'. ',Lname) as wname, positn, department")->whereNot("positn", "LIKE", "%DRIVER%")->whereNot("positn", "LIKE", "%PRE-DELIVERY-INSPECTOR%")->where("eRem", "Active")->orderBy("wname")->get();
    }

    public function fetchAdminEmployee()
    {
        return Employee::selectRaw("empid, concat(Fname,' ',LEFT(Mname, 1),'. ',Lname) as wname, positn, department")->whereNot("positn", "LIKE", "%DRIVER%")->whereNot("positn", "LIKE", "%PRE-DELIVERY-INSPECTOR%")->where("department", "Administration")->where("eRem", "Active")->orderBy("wname")->get();
    }

    public function fetchEmployeeInfo($search)
    {
        // if by empid or wname
        if (is_numeric($search)) {
            return Employee::where("erem", "active")->where("EmpID", $search)->first();
        } else {
            return Employee::whereRaw("wname LIKE '%" . $search . "%'")->first();
        }
    }

    public function fetchCorporateEmail()
    {
        return Employee::select("division", "wname", "positn", "department", "payco", "corp_email")->whereNotNull("corp_email")->where("eRem", "Active")->orderBy("division")->orderBy("wname")->get();
    }

    public function fetchRestDay($empid)
    {
        $employee = $this->fetchEmployeeInfo($empid);
        $timeid = $employee?->TimeID ?? 1;
        $keys = ["timeinsun1", "timein1", "timeintue1", "timeinwed1", "timeinthu1", "timeinfri1", "timeinsat1"];
        $timesched = TimeSched::select(...$keys)
            ->where("timeid", $timeid)
            ->first();

        // -- Default rest day is weekend
        if (!$timesched || is_null($timesched)) return [0, 6];

        $restdays = [];
        foreach ($keys as $index => $key) {
            if (is_null($timesched->$key) || $timesched->$key == "") array_push($restdays, $index);
        }

        return $restdays;
    }

    public function fetchHolidays($year, $empid)
    {
        $employee = $this->fetchEmployeeInfo($empid);
        $division = trim($employee?->Division);
        return Holidays::select("CalDesc", "CalDate")
            ->whereYear("CalDate", $year)
            ->where(function ($query) use ($division) {
                $query->where("Branch", $division)
                    ->orWhereNull("Branch")
                    ->orWhere("Branch", "");
            })
            ->distinct("CalDate")
            ->orderBy("CalDate")
            ->get();
    }

    public function fetchListRestDay(Request $request)
    {
        $date = Carbon::parse($request->NewSched);
        $dayofweek = (clone $date)->dayOfWeek;

        switch ($dayofweek) {
            case 0:
                $daytocheck = "timeinsun1";
                break;
            case 2:
                $daytocheck = "timeintue1";
                break;
            case 3:
                $daytocheck = "timeinwed1";
                break;
            case 4:
                $daytocheck = "timeinthu1";
                break;
            case 5:
                $daytocheck = "timeinfri1";
                break;
            case 6:
                $daytocheck = "timeinsat1";
                break;
            default:
                $daytocheck = "timein1";
        }

        $timescheds = TimeSched::selectRaw("timeid as value, RTRIM(remarks) as label")
            ->whereNull($daytocheck)
            ->whereNotNull("remarks")
            ->whereNot("remarks", "")
            ->where("time_status", 0)
            ->orderBy("remarks")
            ->get();

        return response()->json($timescheds);
    }
}
