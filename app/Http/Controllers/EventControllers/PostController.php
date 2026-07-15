<?php

namespace App\Http\Controllers\EventControllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PostController extends Controller
{
    //

    public function createPost(Request $request)
    {
        event($request->post);
    }
}
