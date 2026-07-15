<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Onboarding;
use App\Models\User;
use App\Models\WebConUser;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $fields = $request->validate(['empId' => 'required|string', 'password' => 'required|string']);

        $user = User::create([
            'EmpID' => $fields['empId'],
            'PinCde' => $fields['password']
        ]);

        $token = $user->createToken('token')->plainTextToken;

        $response = [
            'user' => $user,
            'token' => $token,
        ];

        return response($response, 201);
    }

    public function login(Request $request)
    {
        $employee = new EmployeeController();
        $fields = $request->validate(['empId' => 'required', 'password' => 'required|string'], ["empId.required" => "Employee number is required!", "password.required" => "Password is required!"]);

        $user = User::where('EmpID', '=', $fields['empId'])->where('PinCde', '=', $fields['password'])->first();
        if (!$user || trim($user->PinCde, " ") != trim($fields['password'], " ")) {
            return response([
                'message' => 'Bad Credentials!',
                'status' => 401
            ]);
        }
        $branch = $employee->getBranch($user->EmpID);

        $isFirstLoggedIn = WebConUser::where('emp_id', '=', $user->EmpID)->first();

        if (!$isFirstLoggedIn) {
            $firstName = explode(' ', $user->Fname)[0];
            $lastName = $user->Lname;
            $newHandler = strtolower($firstName . $lastName);

            WebConUser::create(['emp_id' => $user->EmpID, 'username' => $newHandler]);

            Onboarding::create([
                "empid" => $user->EmpID
            ]);
        }

        $token = $user->createToken('token')->plainTextToken;

        $response = [
            'user' => $user,
            'token' => $token,
            'username' => $this->fetchUsername($user->EmpID),
            'status' => 201
        ];

        return response($response, 201)
            ->withCookie(cookie(
                'currentbrcode',
                trim($branch->BrCode),
                120,
                '/',
                null,
                true,
                true,
                false,
                'Lax'
            ))
            ->withCookie(cookie(
                'currentuser',
                $user->EmpID,
                120,
                '/',
                null,
                true,
                true,
                false,
                'Lax'
            ));
    }

    public function fetchUsername($id)
    {
        $user = WebConUser::where('emp_id', '=', $id)->first();
        if ($user) {
            return $user->username;
        } else {
            $user = User::where('empid', '=', $id)->first();
            return strtolower($user->Fname) . strtolower($user->Lname);
        }
    }

    public function checkIp(Request $request)
    {
        $ipv4 = $request->ip();

        $check = Employee::where('registered_comp', $ipv4)->first();

        if ($check) {
            return response(['message' => 'Registered!', 'user' => $check, 'ip' => $ipv4, 'status' => 201]);
        } else {
            return response(['message' => 'Not registered!', 'ip' => $ipv4, 'status' => 200]);
        }
    }


    public function logout(Request $request)
    {
        return [
            'message' => 'Logged Out'
        ];
    }
}
