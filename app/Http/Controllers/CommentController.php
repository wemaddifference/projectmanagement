<?php

namespace App\Http\Controllers;

use App\Models\Bug;
use App\Models\Comment;
use App\Models\Task;
use App\Models\Topic;
use App\Notifications\ProjectNotification;
use Illuminate\Http\Request;

class CommentController extends Controller
{
    /** Resolve and authorize the parent item. */
    public static function resolve(Request $request, string $type, int $id): array
    {
        $model = match ($type) {
            'task' => Task::findOrFail($id),
            'bug' => Bug::findOrFail($id),
            'topic' => Topic::findOrFail($id),
            default => abort(404),
        };
        $project = $model->project;
        abort_unless($project->canView($request->user()), 404);

        return [$model, $project];
    }

    public function store(Request $request)
    {
        $d = $request->validate(['type' => 'required|string', 'id' => 'required|integer', 'body' => 'required|string|max:5000']);
        [$model, $project] = self::resolve($request, $d['type'], $d['id']);
        $this->assertVisibleToUser($model);
        $this->requireContribute($project);

        $comment = $model->comments()->create(['user_id' => $this->me()->id, 'body' => $d['body']]);

        $url = match ($d['type']) {
            'task' => route('projects.tasks.show', [$project, $model]),
            'bug' => route('projects.bugs.show', [$project, $model]),
            default => route('projects.topics.show', [$project, $model]),
        };
        $who = match ($d['type']) {
            'task' => $model->assignees,
            'bug' => collect([$model->assignee, $model->reporter])->filter(),
            default => collect([$model->user]),
        };
        ProjectNotification::send($who, $this->me(), "{$this->me()->name} commented on ".($model->key_label ?? $model->title), $url, 'message');

        return back()->with('success', 'Comment added.');
    }

    public function destroy(Request $request, Comment $comment)
    {
        $model = $comment->commentable;
        $project = $model->project;
        abort_unless($project->canView($this->me()), 404);
        abort_unless($comment->user_id === $this->me()->id || $project->canManage($this->me()), 403);
        $comment->delete();

        return back();
    }
}
