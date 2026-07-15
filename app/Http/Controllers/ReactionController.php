<?php

namespace App\Http\Controllers;

use App\Models\CommentReaction;
use App\Models\Reaction;
use Exception;
use Illuminate\Http\Request;

class ReactionController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //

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
                'reaction' => 'required',
                'reacted_by' => 'required',
                'emp_id' => 'required'
            ]);

            if ($request->type != 'comment') {
                $reaction = Reaction::where('post_id', $request->post_id)->where('emp_id', $request->emp_id)->get();
                if (count($reaction) != 1) {
                    $created = Reaction::create($request->except('type'));

                    $response = [
                        'message' => 'Reacted successfully',
                        'status' => 201,
                    ];

                    if ($created) {
                        return response($response, 201);
                    } else {
                        return response($created->error(), 400);
                    }
                } else {
                    $reactionData = Reaction::find($reaction[0]->id);
                    $updated = $reactionData->update($request->except('type'));

                    $responseUpdate = [
                        'message' => 'Updated successfully',
                        'status' => 200,
                    ];

                    if ($updated) {
                        return response($responseUpdate, 200);
                    } else {
                        return response($updated->error(), 400);
                    }
                }
            } else {
                $reaction = CommentReaction::where('emp_id', $request->emp_id)->where('comment_id', $request->comment_id)->get();

                // $request->merge(['comment_id' => $request->post_id]);
                $data = $request->except(['type', 'post_id']);
                if (count($reaction) === 0) {

                    $created = CommentReaction::insert($data);

                    $response = [
                        'message' => 'Reacted successfully',
                        'status' => 201,
                    ];

                    if ($created) {
                        return response($response, 201);
                    } else {
                        return response($created->error(), 400);
                    }
                } else {
                    $reactionData = CommentReaction::where('comment_id', $request->comment_id)->where('emp_id', $request->emp_id)->get();
                    $updated = CommentReaction::where('id', $reactionData[0]->id)->update($data);
                    $responseUpdate = [
                        'message' => 'Updated successfully',
                        'status' => 200,
                    ];

                    if ($updated) {
                        return response($responseUpdate, 200);
                    } else {
                        return response($updated->error(), 400);
                    }
                }
            }
        } catch (Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function reactionCommentAdd()
    {
        // return 'qew';
        // return $data;
        // $reaction = CommentReaction::where('emp_id', $data->id);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Reaction  $reaction
     * @return \Illuminate\Http\Response
     */
    public function show($post_id, $emp_id)
    {
        $reaction = Reaction::where('post_id', $post_id)->where('emp_id', $emp_id)->get();
        $notExisting = [
            'message' => 'No Reaction',
            'status' => 404,
        ];
        if (count($reaction) > 0) {
            return $reaction;
        } else {
            return response($notExisting, 404);
        }
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Reaction  $reaction
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Reaction $reaction)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Reaction  $reaction
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {

        $reaction = Reaction::find($id);
        if (!$reaction) {
            $reactionComment = CommentReaction::where('id', $id)->delete();
            return $reactionComment;
        }
        return $reaction->delete();
        //
    }
}
