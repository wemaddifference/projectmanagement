<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Topic;
use Illuminate\Http\Request;

class TopicController extends Controller
{
    public function index(Project $project)
    {
        $this->requireStaff();
        $topics = $project->topics()->with('user')->withCount('comments')->orderByDesc('pinned')->latest()->get();

        return view('topics.index', compact('project', 'topics'));
    }

    public function store(Request $request, Project $project)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $d = $request->validate(['title' => 'required|string|max:200', 'body' => 'required|string|max:10000']);
        $t = $project->topics()->create($d + ['user_id' => $this->me()->id]);

        return redirect()->route('projects.topics.show', [$project, $t])->with('success', 'Topic posted.');
    }

    public function show(Project $project, Topic $topic)
    {
        $this->requireStaff();
        $topic->load(['user', 'comments.user', 'attachments.user']);

        return view('topics.show', compact('project', 'topic'));
    }

    public function update(Request $request, Project $project, Topic $topic)
    {
        $this->requireStaff();
        abort_unless($topic->user_id === $this->me()->id || $project->canManage($this->me()), 403);
        $d = $request->validate(['title' => 'sometimes|required|string|max:200', 'body' => 'sometimes|required|string|max:10000']);
        if ($project->canManage($this->me())) {
            $d['pinned'] = $request->boolean('pinned', $topic->pinned);
            $d['locked'] = $request->boolean('locked', $topic->locked);
        }
        $topic->update($d);

        return back();
    }

    public function destroy(Project $project, Topic $topic)
    {
        $this->requireStaff();
        abort_unless($topic->user_id === $this->me()->id || $project->canManage($this->me()), 403);
        $topic->delete();

        return redirect()->route('projects.topics.index', $project)->with('success', 'Topic deleted.');
    }
}
