<?php

namespace App\Http\Controllers;

use App\Events\Post\NewPostEvent;
use App\Http\Controllers\Helper\FileStorageCtrl;
use App\Models\Celebration;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\AuthController;
use App\Models\Comment;
use App\Models\PostImage;
use App\Models\PostReactions;
use App\Models\PostVideo;
use App\Models\User;
use App\Models\WebConUser;
use Exception;
use Illuminate\Support\Facades\Crypt;

class PostController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        // Latest 30 posts only, with related rows loaded in bulk
        $posts = Post::orderBy('created_at', 'desc')->limit(30)->get();
        $ids = $posts->pluck('post_id')->all();
        $empIds = $posts->pluck('emp_id')->unique()->values()->all();

        $images = PostImage::whereIn('post_id', $ids)->get()->groupBy('post_id');
        $videos = PostVideo::whereIn('post_id', $ids)->get()->groupBy('post_id');
        $reactions = PostReactions::whereIn('post_id', $ids)->orderBy('created_at', 'desc')->get()->groupBy('post_id');
        $commentCounts = Comment::whereIn('post_id', $ids)
            ->selectRaw('post_id, COUNT(*) as total')
            ->groupBy('post_id')
            ->pluck('total', 'post_id');

        // Usernames (trimmed, because CHAR columns can be space padded)
        $usernames = WebConUser::whereIn('emp_id', $empIds)->get()
            ->mapWithKeys(fn ($u) => [trim($u->emp_id) => $u->username]);
        $employees = User::whereIn('EmpID', $empIds)->get()
            ->mapWithKeys(fn ($u) => [trim($u->EmpID) => strtolower(trim($u->Fname) . trim($u->Lname))]);

        $array_posts = [];
        foreach ($posts as $post) {
            $postImages = $images->get($post->post_id, collect())->values();
            $postVideo = $videos->get($post->post_id, collect())->values();
            $postReactions = $reactions->get($post->post_id, collect());

            foreach ($postImages as $postImage) {
                $postImage->image = route('file.view', Crypt::encryptString($postImage->image));
            }

            foreach ($postVideo as $postVid) {
                $postVid->video = route('file.view', Crypt::encryptString($postVid->video));
            }

            if ($postReactions->isNotEmpty()) {
                $post->reaction = $postReactions->map(fn ($r) => [
                    'id' => $r->id,
                    'type' => $r->reaction,
                    'emp_id' => $r->emp_id,
                    'reacted_by' => $r->reacted_by,
                    'created_at' => $r->created_at,
                ])->values()->all();
            }

            $empId = trim($post->emp_id);
            $post->username = $usernames[$empId] ?? $employees[$empId] ?? '';

            $array_posts[] = [
                'post' => $post,
                'images' => $postImages,
                'video' => $postVideo,
                'reactionCount' => $postReactions->count(),
                'commentCount' => (int) ($commentCounts[$post->post_id] ?? 0),
            ];
        }

        return response()->json($array_posts);
    }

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
                'caption' => 'required',
                'posted_by' => 'required',
                'emp_id' => 'required'
            ]);

            $response = [
                'message' => 'Post has been created successfully',
                'status' => 201,
            ];

            DB::transaction(function () use ($request) {
                $filestorage = new FileStorageCtrl();
                $post = Post::create([
                    "caption" => $request->caption,
                    "posted_by" => $request->posted_by,
                    "emp_id" => $request->emp_id
                ]);

                // Initialize postData with the created post
                $postData = [
                    'post' => $post,
                    'images' => [],
                    'video' => []
                ];

                if ($request->has('images')) {
                    $post_id = $post->post_id;
                    foreach ($request->file('images') as $imageFile) {

                        $path = $filestorage->storeFile($imageFile, "posts");
                        $image = PostImage::create([
                            'post_id' => $post_id,
                            'image' => $path,
                        ]);

                        $postData['images'][] = $image;
                    }
                }

                if ($request->has('video')) {
                    $post_id = $post->post_id;

                    $videoFile = $request->file('video');
                    $path = $filestorage->storeFile($videoFile[0], "posts");
                    $video = PostVideo::create([
                        'post_id' => $post_id,
                        'video' => $path,
                    ]);
                    $postData['video'][] = $video;
                }


                event(new NewPostEvent($postData));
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
     * @param  \App\Models\Post  $post
     * @return \Illuminate\Http\Response
     */
    public function show($post_id)
    {
        $posts = Post::where('post_id', '=', $post_id)->orderBy('created_at', 'desc')->get();

        $array_posts = [];
        foreach ($posts as $post) {
            $postImages = PostImage::where('post_id', '=', $post->post_id)->get();
            $postVideo = PostVideo::where('post_id', '=', $post->post_id)->get();
            $postReactions = PostReactions::where('post_id', '=', $post->post_id)->orderBy('created_at', 'desc')->get();
            $reactionCount =  PostReactions::where('post_id', '=', $post->post_id)->count();
            $commentCount =  Comment::where('post_id', '=', $post->post_id)->count();

            if (count($postImages)) {
                foreach ($postImages as $postImage) {

                    $postImage->image = route('file.view', Crypt::encryptString($postImage->image));
                }
            }

            if (count($postVideo)) {
                foreach ($postVideo as $postVid) {
                    $postImage->image = route('file.view', Crypt::encryptString($postVid->video));
                }
            }

            $reactionArray = [];
            if (count($postReactions)) {
                foreach ($postReactions as $postReaction) {
                    $new = [
                        'id' =>  $postReaction->id,
                        'type' => $postReaction->reaction,
                        'emp_id' => $postReaction->emp_id,
                        'reacted_by' => $postReaction->reacted_by,
                        'created_at' => $postReaction->created_at
                    ];
                    array_push($reactionArray, $new);
                }

                $post->reaction = $reactionArray;
            }

            $user = User::where('empid', '=', $post->emp_id)->first();
            $wname = strtolower($user->lname) . strtolower($user->fname);
            $post->username = str_replace(' ', '', $wname);

            $newData = [
                'post' => $post,
                'images' => $postImages,
                'video' => $postVideo,
                'reactionCount' => $reactionCount,
                'commentCount' => $commentCount
            ];

            array_push($array_posts, $newData);
        }

        return $array_posts[0];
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
        $post = Post::find($id);
        $postImages =  PostImage::where('post_id', '=', $id)->get();
        $postVideos =  PostVideo::where('post_id', '=', $id)->get();
        $postReactions =  PostReactions::where('post_id', '=', $id)->delete();
        $comments =  Comment::where('post_id', '=', $id)->get();
        $filestorage = new FileStorageCtrl();


        if (count($postImages)) {
            foreach ($postImages as $postImage) {
                $filestorage->deleteFile(Crypt::encryptString($postImage->image));
                PostImage::where('id', '=', $postImage->id)->delete();
            }
        }

        if (count($postVideos)) {
            foreach ($postVideos as $postVideo) {
                $filestorage->deleteFile(Crypt::encryptString($postVideo->video));
                PostVideo::where('id', '=', $postVideo->id)->delete();
            }
        }


        if (count($comments)) {
            foreach ($comments as $comment) {
                $commentImages =  DB::connection('portal')->table('comment_images')->where('comment_id', '=', $comment->id)->get();
                $commentVideos =  DB::connection('portal')->table('comment_videos')->where('comment_id', '=', $comment->id)->get();
                $commentReactions =  DB::connection('portal')->table('comment_reactions')->where('comment_id', '=', $comment->id)->get();

                if (count($commentImages)) {
                    foreach ($commentImages as $commentImage) {
                        $filestorage->deleteFile(Crypt::encryptString($commentImage->image));
                        DB::connection('portal')->table('comment_images')->where('comment_id', '=', $comment->id)->delete();
                    }
                }

                if (count($commentVideos)) {
                    foreach ($commentVideos as $commentVideo) {
                        $filestorage->deleteFile(Crypt::encryptString($commentVideo->video));
                        DB::connection('portal')->table('comment_videos')->where('comment_id', '=', $comment->id)->delete();
                    }
                }

                if (count($commentReactions)) {
                    DB::connection('portal')->table('comment_reactions')->where('comment_id', '=', $comment->id)->delete();
                }

                Comment::where('id', '=', $comment->id)->delete();
            }
        }

        $delete = $post->delete();
        return $delete;
    }

    /**
     * Display the specified resource.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Post  $post
     * @return \Illuminate\Http\Response
     */
    public function employee_post($emp_id)
    {
        $auth = new AuthController;
        $posts = Post::where('emp_id', '=', $emp_id)->orderBy('created_at', 'desc')->get();

        $array_posts = [];
        foreach ($posts as $post) {
            $postImages = PostImage::where('post_id', '=', $post->post_id)->get();
            $postVideo = PostVideo::where('post_id', '=', $post->post_id)->get();
            $postReactions = PostReactions::where('post_id', '=', $post->post_id)->orderBy('created_at', 'desc')->get();
            $reactionCount =  PostReactions::where('post_id', '=', $post->post_id)->count();
            $commentCount =  Comment::where('post_id', '=', $post->post_id)->count();

            if (count($postImages)) {
                foreach ($postImages as $postImage) {
                    $postImage->image = route('file.view', Crypt::encryptString($postImage->image));
                }
            }

            if (count($postVideo)) {
                foreach ($postVideo as $postVid) {
                    $postVid->video = route('file.view', Crypt::encryptString($postVid->video));
                }
            }

            $reactionArray = [];
            if (count($postReactions)) {
                foreach ($postReactions as $postReaction) {
                    $new = [
                        'id' =>  $postReaction->id,
                        'type' => $postReaction->reaction,
                        'emp_id' => $postReaction->emp_id,
                        'reacted_by' => $postReaction->reacted_by,
                        'created_at' => $postReaction->created_at
                    ];
                    array_push($reactionArray, $new);
                }

                $post->reaction = $reactionArray;
            }


            $post->username = $auth->fetchUsername($emp_id);

            $newData = [
                'post' => $post,
                'images' => $postImages,
                'video' => $postVideo,
                'reactionCount' => $reactionCount,
                'commentCount' => $commentCount
            ];

            array_push($array_posts, $newData);
        }

        return $array_posts;
    }


    public function employee_username($username)
    {
        $user =  DB::connection('portal')->table('user')->where('username', '=', $username)->first();

        if ($user) {
            $posts = $this->getPostAndMessages($user->emp_id);

            $userInfo = DB::connection('pis')->table('tEmployee')->where('EmpID', '=', $user->emp_id)->first();


            $cover_photo = "";

            if (isset($user->image)) {
                $cover_photo = route('file.view', Crypt::encryptString($user->image));
            }

            $response = [
                'username' => $user->username,
                'message' => 'Fetched Successfully',
                'emp_id' => $user->emp_id,
                'firstName' => $userInfo->Fname,
                'lastName' => $userInfo->Lname,
                'position' => $userInfo->Positn,
                'division' => $userInfo->Division,
                'department' => $userInfo->Department,
                'date_hired' => $userInfo->dHired,
                'date_of_birth' => $userInfo->DOB,
                'cover_photo' => $cover_photo,
                'contact_number' => $userInfo->mobile,
                'email' => $userInfo->corp_email,
                'level_type' => $userInfo->leveltype,
                'posts' => $posts,
                'bio' => $user->bio,
                'status' => 200,
            ];

            return response($response, 200);
        } else {
            $response = [
                'message' => 'User do not exist',
                'status' => 404,
            ];
            return response($response, 404);
        }
    }

    public function getPostAndMessages($emp_id)
    {
        $all = [];
        $posts = Post::selectRaw("caption, emp_id , CAST(created_at as DATETIME) as created_at, post_id, posted_by")->where('emp_id', $emp_id)->orderBy('created_at', 'desc')->get();
        $messages = Celebration::selectRaw("msg as caption, msg_from as emp_id, CAST(date_posted as DATETIME) as created_at, 0 as post_id, msg_type, CONCAT(fname,' ',lname) as posted_by")
            ->join('temployee', 'temployee.empid', '=', 'tbl_Celebration.msg_from')
            ->where('msg_to', $emp_id)->orderBy('date_posted', 'desc')->get();
        $auth = new AuthController;

        foreach ($posts as $post) {
            $post->msg_type = "Webcon post";
            array_push($all, $post);
        }

        array_push($all, ...$messages);

        usort($all, function ($a, $b) {
            return $a->date_posted < $b->date_posted;
        });

        $array_posts = [];
        foreach ($all as $post) {
            $postImages = PostImage::where('post_id', '=', $post->post_id)->get();
            $postVideo = PostVideo::where('post_id', '=', $post->post_id)->get();
            $postReactions = PostReactions::where('post_id', '=', $post->post_id)->orderBy('created_at', 'desc')->get();
            $reactionCount =  PostReactions::where('post_id', '=', $post->post_id)->count();
            $commentCount =  Comment::where('post_id', '=', $post->post_id)->count();

            if (count($postImages)) {
                foreach ($postImages as $postImage) {
                    $postImage->image = route('file.view', Crypt::encryptString($postImage->image));
                }
            }

            if (count($postVideo)) {
                foreach ($postVideo as $postVid) {
                    $postVid->video = route('file.view', Crypt::encryptString($postVid->video));
                }
            }

            $reactionArray = [];
            if (count($postReactions)) {
                foreach ($postReactions as $postReaction) {
                    $new = [
                        'id' =>  $postReaction->id,
                        'type' => $postReaction->reaction,
                        'emp_id' => $postReaction->emp_id,
                        'reacted_by' => $postReaction->reacted_by,
                        'created_at' => $postReaction->created_at
                    ];
                    array_push($reactionArray, $new);
                }

                $post->reaction = $reactionArray;
            }

            $post->username = $auth->fetchUsername($post->emp_id);

            $newData = [
                'post' => $post,
                'images' => $postImages,
                'video' => $postVideo,
                'reactionCount' => $reactionCount,
                'commentCount' => $commentCount
            ];

            array_push($array_posts, $newData);
        }

        return $array_posts;
    }
}
