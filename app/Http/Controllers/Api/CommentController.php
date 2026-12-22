<?php

namespace App\Http\Controllers\Api;

use App\Http\Api\Serializer;
use App\Http\Controllers\Controller;
use App\Http\Controllers\CommentController as WebComments;
use App\Notifications\ProjectNotification;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    public function store(Request $request)
    {
        $d = $request->validate(['type' => 'required|in:task,bug,topic', 'id' => 'required|integer', 'body' => 'required|string|max:5000']);
        [$model, $project] = WebComments::resolve($request, $d['type'], $d['id']);
        $this->assertVisibleToUser($model);
        $this->requireContribute($project);
        $comment = $model->comments()->create(['user_id' => $this->me()->id, 'body' => $d['body']])->load('user');
        if ($d['type'] === 'task') {
            ProjectNotification::send($model->assignees, $this->me(), "{$this->me()->name} commented on {$model->key_label}", route('projects.tasks.show', [$project, $model]), 'message');
        }

        return response()->json(['comment' => Serializer::comment($comment)], 201);
    }
}
