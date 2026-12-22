<?php

namespace App\Http\Controllers\Api;

use App\Http\Api\Serializer;
use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $user = $this->me();
        $q = Project::visibleTo($user)->with('owner')->where('is_template', false);
        $request->query('filter') === 'all' ? $q : $q->where('is_archived', false);
        $projects = $q->orderBy('name')->get()->map(function ($p) {
            return Serializer::project($p) + ['open_tasks' => $p->tasks()->whereHas('status', fn ($s) => $s->where('is_closed', false))->count()];
        });

        return response()->json(['projects' => $projects->values()]);
    }

    public function show(Project $project)
    {
        $user = $this->me();
        $client = $user->isClient();
        $project->load(['owner', 'statuses', 'members']);
        $tasks = $project->tasks()->when($client, fn ($q) => $q->whereHas('list', fn ($l) => $l->where('flag', 'external')));
        $total = (clone $tasks)->count();
        $closed = (clone $tasks)->whereHas('status', fn ($s) => $s->where('is_closed', true))->count();

        return response()->json(['project' => Serializer::project($project) + [
            'statuses' => $project->statuses->map(fn ($s) => Serializer::status($s))->values(),
            'members' => $project->members->map(fn ($m) => Serializer::person($m) + ['project_role' => $m->pivot->role])->values(),
            'task_total' => $total, 'task_closed' => $closed,
            'overdue' => (clone $tasks)->whereDate('due_date', '<', today())->whereHas('status', fn ($s) => $s->where('is_closed', false))->count(),
            'can_contribute' => $project->canContribute($user) && ! $client,
            'task_lists' => $project->taskLists()->when($client, fn ($q) => $q->where('flag', 'external'))->get(['id', 'name']),
        ]]);
    }
}
