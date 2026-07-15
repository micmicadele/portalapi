<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Helper\FileStorageCtrl;
use App\Models\ConcernFiles;
use App\Models\ConcernImage;
use App\Models\Concerns;
use App\Models\ConcernsConvo;
use App\Models\Employee;
use App\Models\HelpDeskUser;
use App\Models\Recommendation;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class HelpDeskController extends Controller
{
    public function getAllConcerns($empid)
    {
        $concerns = Concerns::selectRaw("tbl_concerns.uid, particulars, file_id, file_uploaded, encoded_by as encoded_id, encoded_date, seen_by as seen_id, evaluated_by as evaluated_id, evaluated_date, encoded_name=(RTRIM(temployee.FName)+', '+RTRIM(temployee.LName)), forward_by=(RTRIM(employee2.FName)+', '+RTRIM(employee2.LName)), forward_to, posted, evaluated_by=(RTRIM(employee1.FName)+', '+RTRIM(employee1.LName)), temployee.division as branch, recommendation, recommended_by, rate, temployee.Department, temployee.Division")
            ->leftJoin("pis.dbo.temployee", "temployee.empid", "=", "tbl_concerns.encoded_by")
            ->leftJoin("pis.dbo.temployee as employee1", function ($join) {
                $join->on(DB::raw("NULLIF(LTRIM(RTRIM(tbl_concerns.evaluated_by)), '')"), "=", "employee1.empid");
            })
            ->leftJoin("pis.dbo.temployee as employee2", "employee2.empid", "=", "tbl_concerns.forward_by")
            ->leftJoin("tbl_Recommendation", "tbl_Recommendation.source_id", "=", "tbl_concerns.uid")
            ->orderByDesc('tbl_concerns.uid')
            ->get();

        return response()->json($concerns);
    }

    public function getConcerns($empid)
    {
        $list = Concerns::selectRaw("uid, particulars, file_id, file_uploaded, encoded_by as encoded_id, encoded_date, seen_by as seen_id, evaluated_by as evaluated_id, evaluated_date, forward_by, forward_to, posted, (RTRIM(temployee.FName)+', '+RTRIM(temployee.LName)) as encoded_name")
            ->leftJoin('pis.dbo.temployee', 'temployee.empid', '=', 'tbl_Concerns.encoded_by')
            ->where("posted", "<", "4")
            ->orderByDesc('uid')
            ->get();

        $concerns = [];

        foreach ($list as $concern) {
            if ($concern->seen_id != null && $concern->seen_id != $concern->encoded_id) {
                $concern->seen_by = $this->convertedArray($concern->seen_id, $concern->encoded_id);
            } else {
                $concern->seen_by = "";
            }
            $concern->encoded_by = $this->getEmployeeDetails($concern->encoded_id)->cname;
            $concern->encodedbranch = $this->getEmployeeDetails($concern->encoded_id)->division;
            $concern->evaluated_by =  $this->getEmployeeDetails($concern->evaluated_id)->cname;
            $concern->forwarded_by = $this->getEmployeeDetails($concern->forward_by)->cname;
            $concern->forwarded_to = $this->getEmployeeDetails($concern->forward_to)->cname;
            $rec = $this->getRecommendation($concern->uid);
            $concern->recommendation = $rec->recommendation;
            $concern->recommended_by = $this->getEmployeeDetails($rec->recommended_by)->cname;

            array_push($concerns, $concern);
        }

        return response($concerns);
    }

    public function getMyConcerns($empid)
    {
        $concerns = Concerns::select('tbl_Concerns.uid', 'tbl_Concerns.encoded_by', 'tbl_Concerns.encoded_date', 'tbl_Concerns.particulars', DB::raw("CONCAT(fname, ' ', lname) as encoder"), 'rate', 'posted')
            ->leftJoin('pis.dbo.temployee', 'temployee.EmpID', '=', 'tbl_Concerns.encoded_by')
            ->where('tbl_Concerns.encoded_by', $empid)
            ->orderByDesc("encoded_date")
            ->orderBy("posted")
            ->get();
        $arr = [];

        if (count($concerns) != 0) {
            foreach ($concerns as $concern) {
                $concernFiles = ConcernFiles::where("concern_id", $concern->uid)->get();
                if (count($concernFiles) != 0) {
                    foreach ($concernFiles as $file) {
                        $file->url = 'http://127.0.0.1:8000/storage/' . $file->file_path;
                    }
                }

                array_push($arr, ["concerns" => $concern, "files" => $concernFiles]);
            }
        }
        return response()->json($arr);
    }

    public function getHelpdeskUsers()
    {
        return HelpDeskUser::select('temployee.EmpID', 'temployee.wname', 'temployee.department', 'temployee.division')->join('PIS.dbo.temployee', 'temployee.EmpID', '=', 'lb_helpdesk_users.emp_id')->orderBy('temployee.wname')->distinct()->get(['temployee.wname']);
    }

    public function isAdmin($empid)
    {
        return HelpDeskUser::select('isAdmin')->where('emp_id', $empid)->first();
    }

    public function getHpUser($empid)
    {
        $user = HelpDeskUser::select('temployee.EmpID', 'temployee.wname', 'temployee.department', 'temployee.division')
            ->join('PIS.dbo.temployee', 'temployee.EmpID', '=', 'lb_helpdesk_users.emp_id')
            ->where("temployee.EmpID", $empid)
            ->orderBy('temployee.wname')->first();
        $department = [];
        $helpdesk = HelpDeskUser::select('role')->where("emp_id", $empid)->get();
        foreach ($helpdesk as $hp) {
            array_push($department, $hp->role);
        }

        return response()->json(["user" => $user, "departments" => $department]);
    }

    // Employee that is not currently a helpdesk user
    public function getEmployees()
    {
        return Employee::select('temployee.EmpID', 'temployee.wname', 'temployee.department', 'temployee.division')->join('SysDev.dbo.lb_helpdesk_users', 'temployee.EmpID', '!=', 'lb_helpdesk_users.emp_id')->orderBy('temployee.wname')->distinct()->get(['temployee.wname']);
    }

    // Employee's Company available Department
    public function getDepartment($empid)
    {
        $employee = Employee::select('Division')->where('EmpID', $empid)->first();
        return Employee::select('Department')->where('Division', $employee->Division)->distinct()->orderBy('Department')->get(['Department']);
    }

    public function getRecommendation($uid)
    {
        $recommedation = Recommendation::select("recommendation", "recommended_by")->where('source_id', $uid)->first();
        return $recommedation == NULL ? (object) ["recommendation" => "", "recommended_by" => ""] : $recommedation;
    }

    public function getForwardEmployee()
    {
        return Employee::selectRaw("EmpID, CONCAT(Fname, ' ', Lname) as EmpName, Positn")
            ->where("Department", "MIS")
            ->where("eRem", "Active")
            ->whereIn("EmpID", [1366, 1347, 1427, 1429, 1483])
            ->orderBy("Fname")
            ->get();
    }

    public function showConcern(Request $request)
    {
        $request->validate([
            "startdate" => "required",
            "enddate" => "required"
        ]);

        $list = Concerns::selectRaw('uid, particulars, encoded_by as encoded_id, encoded_date, seen_by as seen_id, evaluated_by as evaluated_id, evaluated_date, forward_by, forward_to ,posted')
            ->where('posted', '<', 4)
            ->orWhereBetween('evaluated_date', [$request->startdate, $request->enddate])
            ->orderByDesc('uid')
            ->get();

        $concerns = [];

        foreach ($list as $concern) {
            $concern->encoded_by = $concern->encoded_id == NULL ? '' : $this->getEmployeeDetails($concern->encoded_id)->cname;
            $concern->encodedbranch = $concern->encoded_id == NULL ? '' : $this->getEmployeeDetails($concern->encoded_id)->division;
            $concern->evaluated_by =  $concern->evaluated_id == NULL ? '' : $this->getEmployeeDetails($concern->evaluated_id)->cname;
            $concern->forwarded_by = $concern->forward_by == NULL ? '' : $this->getEmployeeDetails($concern->forward_by)->cname;
            $concern->forwarded_to = $concern->forward_to == NULL ? '' : $this->getEmployeeDetails($concern->forward_to)->cname;
            array_push($concerns, $concern);
        }

        if (count($concerns) != 0) {
            return response($concerns);
        }
    }

    public function updateToSeenConcern(Request $request)
    {
        try {
            $request->validate([
                "uid" => "required",
                "empid" => "required"
            ]);

            $update = null;
            $find = Concerns::select("encoded_by", "seen_by", "posted")->where("uid", $request->uid)->first();

            if ($find->seen_by != "" && $request->empid != $find->encoded_by) {
                $initial_data = Concerns::select("seen_by")
                    ->where("uid", $request->uid);
                $check = (clone $initial_data)->where("seen_by", "LIKE", "%" . $request->empid . "%")->first();

                if (!$check) {
                    $concern = (clone $initial_data)->first();
                    $update = (clone $initial_data)->update([
                        "seen_by" => $concern->seen_by . "," . $request->empid,
                        "posted" => 1
                    ]);
                }
            } else if ($request->empid != $find->encoded_by && $find->posted == 0) {
                $update = Concerns::where("uid", $request->uid)->update([
                    "seen_by" => $request->empid,
                    "posted" => 1
                ]);
            } else {
                $update = Concerns::where("uid", $request->uid)->update([
                    "seen_by" => $request->empid
                ]);
            }

            if ($update) {
                return response()->json(["message" => "Concern successfully seen!"], 201);
            }
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function updateToForwardedConcern(Request $request)
    {
        $request->validate([
            "empid" => "required",
            "forwardedto" => "required",
            "uid" => "required"
        ]);

        $notif = new NotificationController;
        $employee = new EmployeeController;

        $update = Concerns::where("uid", $request->uid)->update([
            "forward_by" => $request->empid,
            "forward_to" => $request->forwardedto
        ]);

        $forward_by = $employee->getEmployeeInfo($request->empid);
        $message = "Concern #" . $request->uid . " has been forwarded to the user by " . $forward_by->wname;

        $notif->addNotification(["empId" => $request->forwardedto, "message" => $message]);

        if ($update) {
            return response()->json(["message" => "Concern successfully forwarded!", "status" => 201]);
        }
    }

    public function updateForChecking(Request $request)
    {
        $request->validate([
            "uid" => "required"
        ]);

        $update = Concerns::where("uid", $request->uid)->update([
            "posted" => 3
        ]);

        if ($update) {
            return response()->json(["message" => "Concern successfully for checking!", "status" => 201]);
        }
    }

    public function postConcern(Request $request)
    {
        // -- Date Format
        date_default_timezone_set("Asia/Hong_Kong");
        try {
            $filestorage = new FileStorageCtrl();
            $date = Carbon::now()->format('Y-m-d');
            $create = Concerns::create([
                "particulars" => $request->particulars,
                "encoded_by" => $request->encoded_by,
                "encoded_date" => $date
            ]);

            if ($request->has('files')) {
                $date = date("mdYhis");
                foreach ($request->file('files') as $file) {
                    $extension = $file->getClientOriginalExtension();
                    $filename = $date . "." . $extension;
                    $filestorage->storeFile($file, "helpdesk", $filename);
                    Concerns::where("uid", $create->uid)->update([
                        "file_id" => $date,
                        "file_uploaded" => $filename
                    ]);
                }
            }
            return response()->json(["message" => "Success", "status" => 201]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(["message" => "Error: " . $e], 400);
        }
    }


    public function postReply(Request $request)
    {
        // -- Date Format
        date_default_timezone_set("Asia/Hong_Kong");

        $request->validate([
            "uid" => "required",
            "empid" => "required"
        ]);

        try {
            DB::transaction(function () use ($request) {
                $filestorage = new FileStorageCtrl();
                $date = date("mdYhis");
                $create = ConcernsConvo::create([
                    "headuid" => $request->uid,
                    "sender" => $request->empid,
                    "msg" => $request->message
                ]);

                if ($request->has('file')) {
                    $file = $request->file('file');
                    $extension = $file->getClientOriginalExtension();
                    $filename = $date . "." . $extension;
                    $filestorage->storeFile($file, "helpdesk", $filename);
                    ConcernsConvo::where("uid", $create->uid)->where("headuid", $request->uid)->update([
                        "file_id" => $date,
                        "file_attachment" => $filename
                    ]);
                }
                $this->updateToSeenConcern($request);
            });
            return response()->json(["message" => "Successful reply!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(["message" => "Error: " . $e], 400);
        }
    }

    public function acceptConcern(Request $request)
    {
        // -- Date Format
        date_default_timezone_set("Asia/Hong_Kong");

        $request->validate([
            "uid" => "required",
            "empid" => "required",
        ]);

        try {
            DB::transaction(function () use ($request) {
                $find = Concerns::select("seen_by")->where("uid", $request->uid)->first();
                $now = Carbon::now()->format("Y-m-d");
                if ($find->seen_by != null && $request->empid != $find->seen_by) {
                    $check = Concerns::select("seen_by")
                        ->where("uid", $request->uid)
                        ->where("seen_by", "LIKE", "%" . $request->empid . "%")
                        ->first();

                    if (!$check) {
                        $seen_by = $check->seen_by . "," . $request->empid;
                        Concerns::where("uid", $request->uid)
                            ->where("seen_by", "LIKE", "%" . $request->empid . "%")
                            ->update([
                                "seen_by" => $seen_by
                            ]);
                    }
                } else if ($request->empid != $find->seen_by) {
                    Concerns::where("uid", $request->uid)->update([
                        "seen_by" => $request->empid
                    ]);
                }

                $check = Concerns::where("uid", $request->uid)->where("evaluated_by", "!=", "")->first();

                if ($check) {
                    Concerns::where("uid", $request->uid)
                        ->update([
                            "evaluated_by" => $request->empid,
                            "evaluated_date" => $now,
                            "seen_by" => $request->empid,
                            "posted" => 2
                        ]);
                } else {
                    Concerns::where("uid", $request->uid)
                        ->update([
                            "evaluated_by" => $request->empid,
                            "evaluated_date" => $now,
                            "posted" => 2
                        ]);
                }
            });
            return response()->json(["message" => "Concern successfully accepted!"], 201);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(["error" => $e], 400);
        }
    }

    public function addRecommendation(Request $request)
    {
        // -- Date Format
        date_default_timezone_set("Asia/Hong_Kong");

        $request->validate([
            'uid' => 'required',
            'empid' => 'required',
            'recmsg' => 'required',
        ]);

        try {
            DB::transaction(function () use ($request) {
                Recommendation::create([
                    "source_id" => $request->uid,
                    "recommendation" => $request->empid,
                    "recommended_by" => $request->recmsg,
                    "recommended_date" => date("Y-m-d")
                ]);
            });
            return response()->json(["message" => "Successfully added to recommendation!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(["error" => $e], 400);
        }
    }

    public function addHelpDeskUser(Request $request)
    {
        $request->validate([
            'empid' => 'required',
            'role' => 'required',
            'session_empid' => 'required'
        ]);

        try {
            $check = HelpDeskUser::where('emp_id', $request->empid)->first();
            if ($check) {
                return response()->json(["message" => "Employee is already a helpdesk user.", "status" => 200]);
            }
            DB::transaction(function () use ($request) {
                foreach ($request->role as $role) {
                    $check = HelpDeskUser::where('emp_id', $request->empid)->where('role', $role)->first();

                    if (!$check) {
                        HelpDeskUser::create([
                            "emp_id" => $request->empid,
                            "role" => trim($role["Department"]),
                            "created_by" => $request->session_empid,
                            "isAdmin" => 0
                        ]);
                    }
                }
            });
            return response()->json(["message" => "User Added!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'error: ' . $e, 'status' => 401]);
        }
    }

    public function updateHelpDeskUser(Request $request)
    {
        $request->validate([
            'empid' => 'required',
            'role' => 'required',
            'session_empid' => 'required'
        ]);

        // $check = HelpDeskUser::where("emp_id", $request->empid)->first();
        // return $check;

        try {
            DB::transaction(function () use ($request) {
                $check = HelpDeskUser::where("emp_id", $request->empid)->first();
                $check->delete();

                foreach ($request->role as $role) {
                    HelpDeskUser::create([
                        "emp_id" => $request->empid,
                        "role" => trim($role["Department"]),
                        "created_by" => $check->created_by,
                        "isAdmin" => 0
                    ]);
                }
            });
            return response()->json(["message" => "User Added!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'error: ' . $e, 'status' => 401]);
        }
    }

    public function updateConcernToDone(Request $request)
    {
        try {
            DB::transaction(function () use ($request) {
                Concerns::where("uid", $request->uid)->update(['posted' => 4]);
            });
            return response()->json(["message" => "Concern Done!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'error: ' . $e, 'status' => 401]);
        }
    }

    public function rateConcern(Request $request)
    {
        try {
            DB::transaction(function () use ($request) {
                Concerns::where("uid", $request->uid)->update(['rate' => $request->rate, "posted" => 4]);
            });
            return response()->json(["message" => "Concern Rated!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'error: ' . $e, 'status' => 401]);
        }
    }

    public function deleteConcern(Request $request)
    {
        try {
            $check = Concerns::where("uid", $request->uid)->where("encoded_by", $request->empid)->first();
            if (!$check) return response()->json(["message" => "Concern not found!", "status" => 401]);
            DB::transaction(function () use ($request) {
                Concerns::where("uid", $request->uid)->where("encoded_by", $request->empid)->delete();
                ConcernsConvo::where("headuid", $request->uid)->delete();
            });
            return response()->json(["message" => "Concern Deleted!", "status" => 201]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json(['message' => 'error: ' . $e, 'status' => 401]);
        }
    }

    public function showConcernDetails(Request $request)
    {
        $request->validate([
            'levelid' => 'required',
            'division' => 'required',
            'empid' => 'required',
            'brcode' => 'required',
            'department' => 'required'
        ]);

        $concerns = [];

        if ($request->levelid < 4) {
            if ($request->brcode == "001") {
                $query = Concerns::select('uid', 'encoded_by', 'particulars', 'encoded_date', 'seen_by', 'evaluated_by', 'evaluated_date', 'posted')
                    ->join('PIS.dbo.tEmployee', 'tbl_Concerns.encoded_by', '=', 'tEmployee.EmpID')
                    ->where([
                        ['tEmployee.Division', 'LIKE', '%' . $request->division],
                        ['tEmployee.Department', $request->department],
                        ['eRem', 'Active'],
                        ['tbl_Concerns.posted', '<', 4],
                    ])
                    ->orderByDesc('tbl_Concerns.uid')
                    ->get();
            } else {
                $query = Concerns::select('uid', 'encoded_by', 'particulars', 'encoded_date', 'seen_by', 'evaluated_by', 'evaluated_date', 'posted')
                    ->join('PIS.dbo.tEmployee', 'tbl_Concerns.encoded_by', '=', 'tEmployee.EmpID')
                    ->where([
                        ['tEmployee.Division', 'LIKE', '%' . $request->division],
                        ['eRem', 'Active'],
                        ['tbl_Concerns.posted', '<', 4],
                    ])
                    ->orderByDesc('tbl_Concerns.uid')
                    ->get();
            }
        } else {
            $query = Concerns::select('uid', 'encoded_by', 'particulars', 'encoded_date', 'seen_by', 'evaluated_by', 'evaluated_date', 'posted')
                ->where([
                    ['encoded_by', $request->empid],
                    ['posted', '<', 4],
                ])
                ->orderByDesc('uid')
                ->get();
        }

        foreach ($query as $concern) {
            array_push($concerns, [
                "uid" => $concern->uid,
                "particulars" => $concern->particulars,
                "encoded_date" => $concern->encoded_date,
                "encoded_by" => $concern->encoded_by,
                'seen_by' => $concern->seen_by,
                "evaluated_by" => $concern->evaluated_by,
                "evaluated_date" => $concern->evaluated_date,
                "status" => $concern->status,
                "unread" => $concern->unread,
                "myconcern" => $concern->myconcern
            ]);
        }
    }

    public function getHelpDeskFile($file)
    {
        $filestorage = new FileStorageCtrl();
        if ($file->file_id) {
            $explode = explode(".", $file->file_uploaded);
            $extension = $explode[count($explode) - 1];
            $filename = $file->file_id . "." . $extension;
            $path = "/helpdesk/" . $file->file_id . "." . $extension;
            return ["file_url" => route('file.view', Crypt::encryptString($path)), "file_name" => $filename, "file_type" => $filestorage->identifyFileExtension($extension), "file_download" => route('file.download', Crypt::encryptString($path))];
        }
        return ["file_url" => null, "file_name" => null, "file_type" => null, "file_download" => null];
    }

    public function getConcenConvos(Request $request)
    {
        $list = [];
        $concern = Concerns::selectRaw("uid, particulars, file_id, file_uploaded, encoded_by as encoded_id, encoded_by as sender, encoded_date, CONCAT (Fname, ' ', Lname) as sender_name, msg = ''")
            ->join("pis.dbo.temployee", "temployee.empid", "=", "tbl_concerns.encoded_by")
            ->where("uid", $request->uid)
            ->whereNotNull("file_id")
            ->first();
        if ($concern) {
            ["file_url" => $concern->file_url, "file_name" => $concern->file_name, "file_type" => $concern->file_type, "file_download" => $concern->file_download] = $this->getHelpDeskFile($concern);
            array_push($list, $concern);
        }
        $convos = ConcernsConvo::selectRaw("tbl_concerns_convo.*, tbl_concerns_convo.file_attachment as file_uploaded, CONCAT (Fname, ' ', Lname) as sender_name")
            ->where("headuid", $request->uid)
            ->join("pis.dbo.temployee", "temployee.empid", "=", "tbl_concerns_convo.sender")
            ->get();
        foreach ($convos as $convo) {
            ["file_url" => $convo->file_url, "file_name" => $convo->file_name, "file_type" => $convo->file_type, "file_download" => $convo->file_download] = $this->getHelpDeskFile($convo);
            array_push($list, $convo);
        }
        return $list;
    }
    public function getSingleConvo(Request $request)
    {
        return Concerns::selectRaw("uid, particulars, file_id, file_uploaded, encoded_by as encoded_id, encoded_date, CONCAT (Fname, ' ', Lname) as encoder_name")
            ->join("pis.dbo.temployee", "temployee.empid", "=", "tbl_concerns.encoded_by")->where("uid", $request->uid)->first();
    }
    public function getEmployee($empid, $compareid)
    {
        return Employee::selectRaw("CONCAT(Fname,' ',Lname) as cname")->where('empid', '!=', $empid)->whereIn('empid', [$compareid])->get();
    }

    public function getUserRole($empid)
    {
        return HelpDeskUser::where('emp_id', $empid)->get();
    }

    public function getEmployeeDetails($empid)
    {
        if ($empid != NULL) {
            return Employee::selectRaw("CONCAT(Fname,' ',Lname) as cname, division")->where('empid', $empid)->first();
        } else {
            return (object) ["cname" => "", "division" => ""];
        }
    }

    public function countMsgRead($uid, $empid)
    {
        $query = ConcernsConvo::selectRaw('COUNT(uid) as ctr')->where([
            ['headuid', $uid],
            ['sender', '!=', $empid],
            ['msgread', 0]
        ])->first();

        return $query ? (int) $query->ctr : 0;
    }

    public function convertedArray($seen_id, $encoded_id)
    {
        $counter = 0;
        $seen = "";
        $seen_ids = explode(",", $seen_id);

        foreach ($seen_ids as $id) {
            if ($counter == 2) {
                $seen .= " and others.";
                break;
            }
            if ($id != $encoded_id) {
                $counter++;
                if ($counter == 1) {
                    $seen = $this->getEmployeeDetails($id)->cname;
                } else {
                    $seen .= ", " . $this->getEmployeeDetails($id)->cname;
                }
            }
        }
        return $seen;
    }
}
