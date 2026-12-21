<?php

use App\Http\Controllers\BannerController;
use App\Http\Controllers\OnBoardingController;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\WfhApplicationController;
use App\Http\Controllers\OtApplicationController;
use App\Http\Controllers\UtApplicationController;
use App\Http\Controllers\OblApplicationController;
use App\Http\Controllers\CrdApplicationController;
use App\Http\Controllers\ObApplicationController;
use App\Http\Controllers\LeaveApplicationController;
use App\Http\Controllers\LoansApplicationController;
use App\Http\Controllers\AdvancesApplicationController;
use App\Http\Controllers\ApproverController;
use App\Http\Controllers\PayrollAdjustmentApplicationController;
use App\Http\Controllers\TimeLogsApplicationController;
use App\Http\Controllers\PayslipApplicationController;
use App\Http\Controllers\ReactionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CCTVRequestController;
use App\Http\Controllers\CelebrationsController;
use App\Http\Controllers\CertificateOfEmploymentController;
use App\Http\Controllers\CorporateEmailController;
use App\Http\Controllers\HealthDeclarationController;
use App\Http\Controllers\EternaController;
use App\Http\Controllers\HelpDeskController;
use App\Http\Controllers\Helper\FileStorageCtrl;
use App\Http\Controllers\Helper\RetroactiveDatesCtrl;
use App\Http\Controllers\LateConsiderationController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SchedLeaveController;
use App\Http\Controllers\TimeAdjustmentApplicationController;
use App\Http\Controllers\VehicleRequestController;
use Illuminate\Support\Facades\File;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/
// Route::get('/employee', [EmployeeController::class , 'index']);

Route::resource('crd', CrdApplicationController::class);
Route::post('/postCrdApproval', [CrdApplicationController::class, 'postForApproval']);
Route::post('/extractCrd', [CrdApplicationController::class, 'extractCrd']);
Route::post('/crdFiled', [CrdApplicationController::class, 'isCrdExists']);
Route::get('/crdApproval/{emp_id}', [CrdApplicationController::class, 'getForApprovals']);
Route::get('/extractCrd/{emp_id}/{refno}', [CrdApplicationController::class, 'getExtractData']);


Route::resource('wfh', WfhApplicationController::class);
Route::post('/postWfhApproval', [WfhApplicationController::class, 'postForApproval']);
Route::post('/extractWfh', [WfhApplicationController::class, 'extractWfh']);
Route::post('/wfhFiled', [WfhApplicationController::class, 'isWfhExists']);
Route::get('/wfhApproval/{emp_id}', [WfhApplicationController::class, 'getForApprovals']);

Route::resource('ot', OtApplicationController::class);
Route::post('/postOtApproval', [OtApplicationController::class, 'postForApproval']);
Route::post('/extractOt', [OtApplicationController::class, 'extractOt']);
Route::post('/otFiled', [OtApplicationController::class, 'isOtExists']);
Route::get('/otApproval/{emp_id}', [OtApplicationController::class, 'getForApprovals']);
Route::get('/otType', [OtApplicationController::class, 'getOvType']);

Route::resource('ut', UtApplicationController::class);
Route::post('/postUtApproval', [UtApplicationController::class, 'postForApproval']);
Route::post('/extractUt', [UtApplicationController::class, 'extractUt']);
Route::post('/utFiled', [UtApplicationController::class, 'isUtExists']);
Route::get('/utApproval/{emp_id}', [UtApplicationController::class, 'getForApprovals']);

Route::resource('obl', OblApplicationController::class);
Route::post('/postOblApproval', [OblApplicationController::class, 'postForApproval']);
Route::post('/extractObl', [OblApplicationController::class, 'extractObl']);
Route::post('/oblFiled', [OblApplicationController::class, 'isOblExists']);
Route::get('/oblApproval/{emp_id}', [OblApplicationController::class, 'getForApprovals']);

Route::resource('ob', ObApplicationController::class);
Route::post('/postObApproval', [ObApplicationController::class, 'postForApproval']);
Route::post('/extractOb', [ObApplicationController::class, 'extractOb']);
Route::post('/obFiled', [ObApplicationController::class, 'isObExists']);
Route::post('/obArrival', [ObApplicationController::class, 'saveObArrival']);
Route::get('/obArrival/{emp_id}', [ObApplicationController::class, "getForObArrival"]);
Route::get('/obApproval/{emp_id}', [ObApplicationController::class, 'getForApprovals']);
Route::get('/extractOb/{emp_id}/{refno}', [ObApplicationController::class, 'getExtractData']);
Route::get('/printOb/{empid}/{refno}', [ObApplicationController::class, "printObt"]);

Route::resource('leave', LeaveApplicationController::class);
Route::post('/postLeaveApproval', [LeaveApplicationController::class, 'postForApproval']);
Route::post('/extractLeave', [LeaveApplicationController::class, 'extractLeave']);
Route::post('/leaveFiled', [LeaveApplicationController::class, 'isLeaveExists']);
Route::get('/leaveApproval/{emp_id}', [LeaveApplicationController::class, 'getForApprovals']);

Route::resource('users', UserController::class);
Route::post('/user_profile', [UserController::class, 'update_user_profile']);
Route::post('/changePassword', [UserController::class, 'changePassword']);
Route::post('/validatePassword', [UserController::class, 'validatePassword']);
Route::get('/employee_username/{username}', [PostController::class, 'employee_username']);

Route::prefix('loans')->group(function () {
    Route::get('/dashboard/{empid}', [LoansApplicationController::class, "show"]);
    Route::get('/extract/{empid}/{loanid}', [LoansApplicationController::class, "getPrintData"]);
});

Route::prefix('advances')->group(function () {
    Route::get('/dashboard/{empid}', [AdvancesApplicationController::class, "show"]);
    Route::post('/extract', [AdvancesApplicationController::class, "getPrintData"]);
});

Route::prefix('library')->group(function () {
    Route::get('/nondrivers', [LibraryController::class, "fetchNonDrivers"]);
    Route::get('/holiday/{year}/{empid}', [LibraryController::class, "fetchHolidays"]);
    Route::get('/corpemail', [LibraryController::class, "fetchCorporateEmail"]);
    Route::get('/restdays/{empid}', [LibraryController::class, "fetchRestDay"]);
    Route::get('/admin/employee', [LibraryController::class, "fetchAdminEmployee"]);
    Route::get('/retroactive-dates', [RetroactiveDatesCtrl::class, "fetchRetroactiveDates"]);

    Route::post('/timescheds', [LibraryController::class, "fetchListRestDay"]);
});

Route::resource('payroll', PayrollAdjustmentApplicationController::class);
Route::post('/timelogs', [TimeLogsApplicationController::class, 'extract']);
Route::post('/payslip', [PayslipApplicationController::class, 'show']);

//celebrations
Route::post('/celebrations', [CelebrationsController::class, 'postMessage']);
Route::post('/view/celebrations/{emp_id}', [CelebrationsController::class, 'viewMessage']);
Route::get('/celebrations', [CelebrationsController::class, 'index']);

Route::get('/allPost/{id}', [PostController::class, 'getPostAndMessages']);

//welcome banner
Route::get('/banner/{emp_id}', [BannerController::class, 'index']);

//leave credits
Route::get('/availablecreds/{emp_id}', [LeaveController::class, 'index']);

//time logs
Route::get('/todaylogs/{emp_id}', [TimeLogsApplicationController::class, 'fetchTodayLogs']);
Route::post('/updateLog', [TimeLogsApplicationController::class, 'clickToLog']);

// Time Adjustments
Route::resource('timeadj', TimeAdjustmentApplicationController::class);
Route::post('/checkDtr', [TimeAdjustmentApplicationController::class, 'checkDtr']);
Route::post('/printAdj', [TimeAdjustmentApplicationController::class, 'printTimeAdjusment']);

Route::get('/branch', [EmployeeController::class, 'getBranches']);
Route::get('/branch/{id}', [EmployeeController::class, 'getBranch']);
Route::resource('post', PostController::class);
Route::resource('quote', QuoteController::class);

Route::resource('comment', CommentController::class);
Route::resource('reaction', ReactionController::class);
Route::get('/reaction/{post_id}/{emp_id}', [ReactionController::class, 'show']);
Route::get('/username/{id}', [AuthController::class, 'fetchUsername']);
Route::get('/employee_post/{emp_id}', [PostController::class, 'employee_post']);

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout']);
Route::post('/remember', [AuthController::class, 'checkIp']);
Route::get('/approver/{emp_id}', [EmployeeController::class, 'getApprover']);

Route::resource('employee', EmployeeController::class);

// Travel Details
Route::resource('vehiclerequest', VehicleRequestController::class);
Route::post('/postVehicleRequest', [VehicleRequestController::class, 'store']);
Route::get('/trdetails', [VehicleRequestController::class, 'show']);
Route::get('/trdetails/{id}', [VehicleRequestController::class, 'getRequest']);
Route::get('/department', [VehicleRequestController::class, 'getDepartment']);
Route::get('/driver', [VehicleRequestController::class, "getDrivers"]);

// Scheduled Leave
Route::resource('scheduledleave', SchedLeaveController::class);
Route::post('/insert/scheduledleave', [SchedLeaveController::class, 'saveLeave']);
Route::post('/all/scheduledleave', [SchedLeaveController::class, 'getSchedLeave']);
Route::post('/duplicate/scheduledleave', [SchedLeaveController::class, 'checkForDuplicates']);
Route::get('/branchholiday/{brcode}', [SchedLeaveController::class, 'getBranchHolidays']);
Route::get('/time_id/{emp_id}', [SchedLeaveController::class, 'getTimeID']);
Route::patch('/resched/scheduledleave', [SchedLeaveController::class, 'updateLeave']);
Route::patch('/finalize/scheduledleave/{emp_id}', [SchedLeaveController::class, 'postSchedule']);
Route::delete('/delete/scheduledleave', [SchedLeaveController::class, 'deleteSchedule']);

//CCTV Request Form
Route::prefix('cctv')->group(function () {
    Route::post('/', [CCTVRequestController::class, 'store']);
    Route::get('/print/{cctvid}', [CCTVRequestController::class, "print"]);
    Route::get('/{refnum}', [CCTVRequestController::class, 'forPrinting']);
});

//Certificate of Employment
Route::post('/post/coe', [CertificateOfEmploymentController::class, 'postCoe']);
Route::get('/coe/{emp_id}', [CertificateOfEmploymentController::class, 'getCoe']);

//Payroll Adjustment
Route::resource('payrolladjustment', PayrollAdjustmentApplicationController::class);
Route::post('/adjustmentpayroll/save', [PayrollAdjustmentApplicationController::class, 'savePayrollAdjustments']);
Route::post('/checkAdjustment', [PayrollAdjustmentApplicationController::class, 'checkPayrollAdjustments']);
Route::get('/payroll/adjustment/{empid}', [PayrollAdjustmentApplicationController::class, 'getPayrollDetails']);
Route::get('/type/adjustment', [PayrollAdjustmentApplicationController::class, 'getAdjustmentsType']);
Route::get('/hrapprover/{division}', [ApproverController::class, 'getHrApprover']);

//Concern
Route::get('/concerns/{empid}', [HelpDeskController::class, 'getConcerns']);
Route::get('/myConcerns/{empid}', [HelpDeskController::class, 'getMyConcerns']);
Route::post('/concerns/save', [HelpDeskController::class, 'postConcern']);
Route::post('/concernConvo', [HelpDeskController::class, 'getConcenConvos']);
Route::post('/singleConcern', [HelpDeskController::class, "getSingleConvo"]);
Route::post('/concerns/all', [HelpDeskController::class, 'showConcern']);
Route::post('/convoSave', [HelpDeskController::class, "postReply"]);
Route::post('/acceptConcern', [HelpDeskController::class, "acceptConcern"]);
Route::post('/recommendConcern', [HelpDeskController::class, "addRecommendation"]);
Route::post('/concern/viewed', [HelpDeskController::class, "updateToSeenConcern"]);
Route::put('/forwardConcern', [HelpDeskController::class, "updateToForwardedConcern"]);
Route::put('/checkingConcern', [HelpDeskController::class, "updateForChecking"]);
Route::post('/doneConcern', [HelpDeskController::class, "updateConcernToDone"]);
Route::post('/rateConcern', [HelpDeskController::class, "rateConcern"]);
Route::post('/deleteConcern', [HelpDeskController::class, "deleteConcern"]);

//Helpdesk
Route::prefix('helpdesk')->group(function () {
    Route::get('/', [HelpDeskController::class, 'getHelpdeskUsers']);
    Route::get('/concerns/{empid}', [HelpDeskController::class, 'getAllConcerns']);
    Route::get('/notuser', [HelpDeskController::class, 'getEmployees']);
    Route::get('/user/{id}', [HelpDeskController::class, 'getHpUser']);
    Route::get('/admin/{id}', [HelpDeskController::class, 'isAdmin']);
    Route::get('/forward', [HelpDeskController::class, "getForwardEmployee"]);
    Route::post('/adduser', [HelpDeskController::class, 'addHelpDeskUser']);
    Route::post('/updateuser', [HelpDeskController::class, 'updateHelpDeskUser']);
});

// Approvals
Route::prefix('approval')->group(function () {
    Route::get('/count/{empid}', [ApproverController::class, "getApproverCount"]);
    Route::get('/show', [ApproverController::class, 'showApprover']);
    Route::get('/showNeed/{empid}', [ApproverController::class, 'showNeedApproval']);
    Route::post('/approveCrd', [ApproverController::class, 'approveCrd']);
    Route::post('/approveLT', [ApproverController::class, 'approveLateConsideration']);
    Route::post('/approveLv', [ApproverController::class, 'approveLv']);
    Route::post('/approveOBT', [ApproverController::class, 'approveOBT']);
    Route::post('/approveOBL', [ApproverController::class, 'approveOBL']);
    Route::post('/approveOt', [ApproverController::class, 'approveOt']);
    Route::post('/approveUt', [ApproverController::class, 'approveUt']);
    Route::post('/approveWfh', [ApproverController::class, 'approveWfh']);
    Route::post('/disapproveCrd', [ApproverController::class, 'disapproveCrd']);
    Route::post('/disapproveLT', [ApproverController::class, 'disapproveLateConsideration']);
    Route::post('/disapproveLv', [ApproverController::class, 'disapproveLv']);
    Route::post('/disapproveOBT', [ApproverController::class, 'disapproveOBT']);
    Route::post('/disapproveOBL', [ApproverController::class, 'disapproveOBL']);
    Route::post('/disapproveOt', [ApproverController::class, 'disapproveOT']);
    Route::post('/disapproveUt', [ApproverController::class, 'disapproveUT']);
    Route::post('/disapproveWfh', [ApproverController::class, 'disapproveWfh']);
});

Route::get('/employeeDepartment/{empid}', [HelpDeskController::class, 'getDepartment']);

Route::resource('Onboarding', OnBoardingController::class);
Route::put("/updateOnboarding", [OnBoardingController::class, "updateOnboarding"]);

Route::prefix('notification')->group(function () {
    Route::get('/all/{empid}', [NotificationController::class, "getNotification"]);
    Route::get("/approval/{empid}", [NotificationController::class, "getApprovalNofication"]);
    Route::get("/helpdesk/{empid}", [NotificationController::class, "getHelpDeskNotification"]);
});

Route::prefix('late-consideration')->group(function () {
    Route::post('/', [LateConsiderationController::class, "store"]);
    Route::post('/extract', [LateConsiderationController::class, "extractLateConsideration"]);
    Route::post('/existing', [LateConsiderationController::class, "checkExisiting"]);
});

// Health Declaration
Route::prefix('health-declaration')->group(function () {
    Route::get('/{empid}', [HealthDeclarationController::class, "show"]);
    Route::get('/print/{uid}', [HealthDeclarationController::class, "print"]);

    Route::post('/', [HealthDeclarationController::class, "store"]);
});

Route::get("/corp-email", [CorporateEmailController::class, "index"]);

Route::prefix('eterna/notification')->group(function () {
    Route::get('/count/{empid}', [EternaController::class, "getEternaCount"]);
});

Route::get('/view-file/{path}', [FileStorageCtrl::class, "viewFile"])->name("file.view");
Route::get('/download-file/{path}', [FileStorageCtrl::class, "downloadFile"])->name("file.download");
Route::get('/user-icon/{empid}', [FileStorageCtrl::class, "getUserProfile"]);

Route::get('/image/{filename}', function ($filename) {
    $path = storage_path('app/public/post/images/' . $filename);
    if (!File::exists($path)) {
        $path = storage_path('app/post/images/' . $filename);
    }

    if (!File::exists($path)) {
        abort(404);
    }

    $file = File::get($path);
    $type = File::mimeType($path);

    $response = Response($file, 200);
    $response->header("Content-Type", $type);
    return $response;
});

Route::get('/video/{filename}', function ($filename) {
    $path = storage_path('app/public/post/videos/' . $filename);
    if (!File::exists($path)) {
        $path = storage_path('app/post/videos/' . $filename);
    }
    if (!File::exists($path)) {
        abort(404);
    }
    $file = File::get($path);
    $type = File::mimeType($path);
    $response = Response($file, 200);
    $response->header("Content-Type", $type);
    return $response;
});

// Route::group(['middleware' => ['auth:sanctum']], function () {
//     Route::post('/logout', [AuthController::class, 'logout']);
// });

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
