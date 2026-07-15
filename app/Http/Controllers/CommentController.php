<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\AuthController;
use App\Models\CommentImage;
use App\Models\CommentReaction;
use App\Models\CommentVideo;
use App\Models\Post;
use App\Models\PostImage;
use App\Models\PostVideo;
use Exception;

class CommentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index() {}

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {
            $request->validate([
                'comment' => 'required',
                'commented_by' => 'required'
            ]);

            $response = [
                'message' => 'Post has been created successfully',
                'status' => 201,
            ];

            DB::transaction(function () use ($request) {
                Comment::create([
                    "post_id" => $request->post_id,
                    "comment" => $request->comment,
                    "commented_by" => $request->commented_by,
                    "emp_id" => $request->emp_id
                ]);
                $latestComment = Comment::orderBy('created_at', 'desc')->first();

                if ($request->has('images')) {
                    $comment_id = $latestComment->id;
                    foreach ($request->file('images') as $imageFile) {
                        $path = $imageFile->store('post/images', 'public');
                        CommentImage::create([
                            'comment_id' => $comment_id,
                            'image' => $path,
                        ]);
                    }
                }

                if ($request->has('video')) {
                    $comment_id = $latestComment->id;
                    $videoFile = $request->file('video')[0];

                    $path = $videoFile->store('post/videos', 'public');
                    CommentVideo::create([
                        'comment_id' => $comment_id,
                        'video' => $path,
                    ]);
                }
            });

            return response($response, 201);
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function show($post_id)
    {
        $comments = Comment::select('id as post_id', 'comment', 'commented_by', 'emp_id', 'created_at')->where('post_id', '=', $post_id)->orderBy('created_at', 'desc')->get();
        $auth = new AuthController;

        $array_comments = [];
        foreach ($comments as $comment) {
            $commentImages = CommentImage::where('comment_id', '=', $comment->post_id)->get();
            $commentVideo = CommentVideo::where('comment_id', '=', $comment->id)->get();
            $commentReactions = CommentReaction::where('comment_id', '=', $comment->post_id)->orderBy('created_at', 'desc')->get();
            $reactionCount =  CommentReaction::where('comment_id', '=', $comment->post_id)->count();


            if (count($commentImages)) {
                foreach ($commentImages as $commentImage) {
                    $newPath = explode('/', $commentImage->image);
                    $appRoot = env('APP_ROOT');
                    $url = $appRoot . '/api/image/' . $newPath[2];
                    $commentImage->image = $url;
                }
            }

            if (count($commentVideo)) {
                foreach ($commentVideo as $commentVid) {
                    $newPath = explode('/', $commentVid->video);
                    $appRoot = env('APP_ROOT');
                    $url = $appRoot . '/api/video/' . $newPath[2];
                    $commentVid->video = $url;
                }
            }

            $reactionArray = [];
            if (count($commentReactions)) {
                foreach ($commentReactions as $commentReaction) {
                    $new = [
                        'id' =>  $commentReaction->id,
                        'type' => $commentReaction->reaction,
                        'emp_id' => $commentReaction->emp_id,
                        'reacted_by' => $commentReaction->reacted_by,
                        'created_at' => $commentReaction->created_at
                    ];
                    array_push($reactionArray, $new);
                }

                $comment->reaction = $reactionArray;
            }

            // $comment->username = DB::connection('sqlsrv2')->table('user')->where('emp_id', '=', $comment->emp_id)->first()->username;
            $comment->posted_by = $comment->commented_by;
            $comment->caption = $comment->comment;
            $comment->username = $auth->fetchUsername($comment->emp_id);

            $newData = [
                'post' => $comment,
                'images' => $commentImages,
                'video' => $commentVideo,
                'reactionCount' => $reactionCount,
            ];

            array_push($array_comments, $newData);
        }

        return $array_comments;
    }


    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Post  $post
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Post $post)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Post  $post
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {

        $post = Comment::find($id);
        $commentImages =  CommentImage::where('comment_id', '=', $id)->get();
        if (count($commentImages)) {
            foreach ($commentImages as $commentImage) {
                $image_path = storage_path() . '/app/' . $commentImage->image;
                unlink($image_path);
                CommentImage::where('id', '=', $commentImage->id)->delete();
            }
        }
        $delete = $post->delete();
        return $delete;
    }
}
