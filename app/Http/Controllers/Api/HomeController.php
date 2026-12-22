<?php

namespace App\Http\Controllers\Api;

use App\Http\Api\Serializer;
use App\Http\Controllers\Controller;
use App\Models\Bug;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeLog;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    private function openTasksFor($user, $ids)
    {
        $q = Task::with(['project', 'status', 'assignees', 'tags', 'list'])->whereIn('project_id', $ids)
            ->whereHas('assignees', fn ($a) => $a->where('users.id', $user->id));
        if ($user->isClient()) {
            $q->whereHas('list', fn ($l) => $l->where('flag', 'external'));
        }

        return $q;
    }

    public function dashboard()
    {
        $user = $this->me();
        $projects = Project::visibleTo($user)->where('is_template', false)->where('is_archived', false)->get();
        $ids = $projects->pluck('id');
        $open = fn () => $this->openTasksFor($user, $ids)->whereHas('status', fn ($s) => $s->where('is_closed', false));

        $milestones = Milestone::with('project')->whereIn('project_id', $ids)->whereNull('completed_at')->whereNotNull('end_date')
            ->when($user->isClient(), fn ($q) => $q->where('flag', 'external'))->orderBy('end_date')->limit(5)->get();

        return response()->json([
            'stats' => [
                'projects' => $projects->where('status', 'active')->count(),
                'my_open_tasks' => $open()->count(),
                'overdue' => $open()->whereDate('due_date', '<', today())->count(),
                'open_bugs' => $user->isClient() ? 0 : Bug::whereIn('project_id', $ids)->where('status', '!=', 'closed')->count(),
                'week_hours' => $user->isClient() ? 0 : round(TimeLog::where('user_id', $user->id)->whereBetween('log_date', [now()->startOfWeek(), now()->endOfWeek()])->sum('minutes') / 60, 1),
            ],
            'my_tasks' => $open()->orderByRaw('due_date is null')->orderBy('due_date')->limit(8)->get()->map(fn ($t) => Serializer::task($t, true))->values(),
            'milestones' => $milestones->map(fn ($m) => ['id' => $m->id, 'name' => $m->name, 'end_date' => $m->end_date?->toDateString(), 'project' => ['id' => $m->project->id, 'name' => $m->project->name]])->values(),
        ]);
    }

    public function myWork(Request $request)
    {
        $user = $this->me();
        $show = in_array($request->query('show'), ['open', 'closed', 'created'], true) ? $request->query('show') : 'open';
        $ids = Project::visibleTo($user)->where('is_template', false)->pluck('projects.id');
        $q = Task::with(['project', 'status', 'assignees', 'tags', 'list'])->whereIn('project_id', $ids);
        if ($user->isClient()) {
            $q->whereHas('list', fn ($l) => $l->where('flag', 'external'));
        }
        if ($show === 'created') {
            $q->where('creator_id', $user->id);
        } else {
            $q->whereHas('assignees', fn ($a) => $a->where('users.id', $user->id))->whereHas('status', fn ($s) => $s->where('is_closed', $show === 'closed'));
        }

        return response()->json(['tasks' => $q->orderByRaw('due_date is null')->orderBy('due_date')->limit(200)->get()->map(fn ($t) => Serializer::task($t, true))->values()]);
    }

    public function notifications(Request $request)
    {
        $user = $this->me();

        return response()->json([
            'unread' => $user->unreadNotifications()->count(),
            'items' => $user->notifications()->limit(50)->get()->map(fn ($n) => [
                'id' => $n->id, 'message' => $n->data['message'] ?? '', 'icon' => $n->data['icon'] ?? 'bell', 'read' => (bool) $n->read_at, 'created_at' => $n->created_at->toIso8601String(),
            ])->values(),
        ]);
    }

    public function readAll()
    {
        $this->me()->unreadNotifications->markAsRead();

        return response()->json(['ok' => true]);
    }
}
