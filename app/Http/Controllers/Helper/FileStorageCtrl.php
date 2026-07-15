<?php

namespace App\Http\Controllers\Helper;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\WebConUser;
use Exception;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class FileStorageCtrl extends Controller
{
    public function storeFile($file, $path, $filename = "")
    {
        try {
            $extension = $file->getClientOriginalExtension();
            $folder = $path;
            $check = $this->identifyFileExtension($extension);

            if ($path == "helpdesk") {
                $folder .= "";
            } else if ($check == "Image") {
                $folder .= "/images";
            } else if ($check == "Video") {
                $folder .= "/videos";
            } else {
                $folder .= "/other_files";
            }

            if (!Storage::disk('linux')->exists($folder)) {
                Storage::disk('linux')->makeDirectory($folder);
            }

            if ($filename != "")  return $file->storeAs($folder, $filename, "linux");
            return $file->store($folder, "linux");
        } catch (Exception $e) {
            throw $e;
        }
    }

    public function deleteFile($path)
    {
        $fullpath = Crypt::decryptString($path);
        abort_unless(Storage::disk('linux')->exists($fullpath), 404);

        return Storage::disk('linux')->delete($fullpath);
    }

    public function viewFile($path)
    {
        $fullpath = Crypt::decryptString($path);
        abort_unless(Storage::disk('linux')->exists($fullpath), 404);

        return response(
            Storage::disk('linux')->get($fullpath),
            200,
            [
                'Content-Type' => Storage::disk('linux')->mimeType($fullpath),
                'Cache-Control' => 'public, max-age=86400',
            ]
        );
    }

    public function downloadFile($path)
    {
        $fullpath = Crypt::decryptString($path);
        abort_unless(Storage::disk('linux')->exists($fullpath), 404);

        return Storage::disk('linux')->download($fullpath);
    }

    public function getUserProfile($empid)
    {
        $portal_user = WebConUser::select("image")->where("emp_id", $empid)->first();
        if ($portal_user && $portal_user->image) return route('file.view', Crypt::encryptString($portal_user->image));

        $employee = Employee::select("img_src")->where("empid", $empid)->where("erem", "Active")->first();
        if ($employee && $employee->img_src) {
            $explode = explode("/", $employee->img_src);
            return route('file.view', Crypt::encryptString("/employees/" . $explode[4]));
        }

        return response("", 404);
    }

    public function identifyFileExtension($extension)
    {
        switch (strtolower($extension)) {
            case "png":
            case "jpg":
            case "jpeg":
            case "svg":
                return "Image";
            case "mp4":
            case "3gp":
            case "mkv":
            case "avi":
            case "mov":
            case "wmv":
            case "webm":
                return "Video";
            default:
                return "File";
        }
    }
}
