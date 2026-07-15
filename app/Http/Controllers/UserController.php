<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Helper\FileStorageCtrl;
use Illuminate\Support\Facades\Storage;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\PostController;
use App\Models\WebConUser;
use Exception;
use Illuminate\Support\Facades\Crypt;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        return User::all();
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function update_user_profile(Request $request)
    {
        try {
            $request->validate([
                'emp_id' => 'required',
            ]);

            $initial = WebConUser::where('emp_id', $request->emp_id);
            $user = (clone $initial)->first();
            if (!$user) return response(['message' => 'Something went wrong', 'status' => 404], 404);

            // Update Bio
            (clone $initial)->update(["bio" => $request->bio]);

            $filestorage = new FileStorageCtrl();
            if ($request->has("image")) {
                // Check and delete if already has image
                if ($user->image && Storage::disk('linux')->exists($user->image)) {
                    $filestorage->deleteFile(Crypt::encryptString($user->image));
                }
                foreach ($request->file('image') as $file) {
                    $path = $filestorage->storeFile($file, "profile");
                    (clone $initial)->update(["image" => $path]);
                }
            }

            return response(['message' => 'User Profile Updated Successfully', 'status' => 201], 201);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function validatePassword(Request $request)
    {
        try {
            $request->validate([
                'old_password' => 'required',
                'emp_id' => 'required'
            ]);

            $user = User::find($request->emp_id);


            if ($user) {
                if (trim($request->old_password) == trim($user->PinCde)) {
                    $response = [
                        'message' => 'Password Verified',
                        'status' => 200
                    ];
                    return response($response, 200);
                } else {
                    $response = [
                        'message' => 'Password Invalid',
                        'status' => 400
                    ];
                    return response($response, 400);
                }
            } else {
                $response = [
                    'message' => 'User do not exist',
                    'status' => 404,
                ];

                return response($response, 404);
            }
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function changePassword(Request $request)
    {
        try {
            $request->validate([
                'password' => 'required',
            ]);

            $user = User::find($request->emp_id);

            if ($user) {
                $data = [
                    'PinCde' => $request->password
                ];
                $updated = $user->update($data);

                if ($updated) {
                    $response = [
                        'message' => 'Password has been successfully updated',
                        'status' => 201
                    ];
                    return response($response, 201);
                } else {
                    $response = [
                        'message' => 'Password has been successfully updated',
                        'status' => 201
                    ];
                    return response($updated->error(), 400);
                }
            } else {
                $response = [
                    'message' => 'User do not exist',
                    'status' => 404,
                ];

                return response($response, 404);
            }
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
