<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Helper\TransactionHistoryCtrl;
use App\Models\Branch;
use App\Models\CCTVRequest;
use App\Models\Employee;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class CCTVRequestController extends Controller
{
    public function index()
    {
        //
    }

    public function store(Request $request)
    {
        date_default_timezone_set("Asia/Hong_Kong");

        try {
            $max = CCTVRequest::select("cctvreqID")->orderByDesc("cctvreqID")->first();
            $cctvid = $max ? intval($max->cctvreqID) + 1 : 1;

            DB::transaction(function () use ($request, $cctvid) {
                $request["cctvreqID"] = $cctvid;
                $request["requestDate"] = Carbon::parse($request->requestDate)->format("Y-m-d");
                $request["incidentDate"] = Carbon::parse($request->incident)->format("Y-m-d h:i:s");

                CCTVRequest::create($request->all());

                $history_data = (object) [
                    'program_name' => 'eSuite',
                    'action_type' => 'Filed CCTV Request record # ' . $cctvid,
                    'UserID' => $request->empid,
                    'employee' => $request->empid
                ];

                app(TransactionHistoryCtrl::class)->record($history_data);
            });
        } catch (Exception $e) {
            return response()->json(["message" => "Insert failed: " . $e->getMessage(), "error" => "Error on VehicleController."]);
        }

        return response()->json(['message' => 'Success', 'cctvreqID' => $cctvid, "status" => 201]);
    }

    public function print($cctvreqID)
    {
        $request = $this->forPrinting($cctvreqID);
        if (empty($request)) {
            return dd("Empty");
        }
        $pdf = "FootageReq_" . " For " . $request->requestorName . "_" . date("j-F Y H:i") . ".pdf";
        $branch = Branch::where("brcode", "001")->first();
        $header = (object) ["title" => "CCTV Footage Request", "BrName" => $branch->BrLoc, "BrAddress" => $branch->BrAddress];
        return Pdf::loadView("forms.CCTVRequest", ["cctv" => $request, "header" => $header])->setPaper("letter", "portrait")->stream($pdf);
    }

    public function forPrinting($cctvreqID)
    {
        $library = new LibraryController;
        $request = CCTVRequest::where("cctvreqID", $cctvreqID)->first();

        if (!empty($request)) {
            $prep = $library->fetchEmployeeInfo($request->preparedBy);
            $noted = $library->fetchEmployeeInfo($request->notedBy);
            $approved = $library->fetchEmployeeInfo($request->approvedBy);

            $request->prepPos = !empty($prep) ? trim($prep->Positn) : '';
            $request->notedPos = !empty($noted) ? trim($noted->Positn) : '';
            $request->approvedPos = !empty($approved) ? trim($approved->Positn) : '';

            return $request;
        } else {
            return [];
        }
    }

    public function destroy()
    {
        //
    }

    public function update()
    {
        //
    }
}
