<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Bug;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeLog;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $user = $this->me();
        $projects = Project::visibleTo($user)->where('is_template', false)->where('is_archived', false)->get();
        $ids = $projects->pluck('id');

        $openTasks = Task::with(['project', 'status'])->whereIn('project_id', $ids)
            ->whereHas('assignees', fn ($q) => $q->where('users.id', $user->id))
            ->whereHas('status', fn ($q) => $q->where('is_closed', false));
        if ($user->isClient()) {
            $openTasks->whereHas('list', fn ($q) => $q->where('flag', 'external'));
        }
        $myTasks = $openTasks->orderByRaw('due_date is null')->orderBy('due_date')->limit(8)->get();

        $overdueCount = Task::whereIn('project_id', $ids)->whereDate('due_date', '<', today())
            ->whereHas('status', fn ($q) => $q->where('is_closed', false))
            ->when(! $user->isAdmin(), fn ($q) => $q->whereHas('assignees', fn ($a) => $a->where('users.id', $user->id)))
            ->count();

        $stats = [
            'projects' => $projects->where('status', 'active')->count(),
            'my_tasks' => (clone $openTasks)->count(),
            'overdue' => $overdueCount,
            'open_bugs' => $user->isClient() ? 0 : Bug::whereIn('project_id', $ids)->where('status', '!=', 'closed')->count(),
            'week_hours' => $user->isClient() ? 0 : round(TimeLog::where('user_id', $user->id)->whereBetween('log_date', [now()->startOfWeek(), now()->endOfWeek()])->sum('minutes') / 60, 1),
        ];

        $milestones = Milestone::with('project')->whereIn('project_id', $ids)->whereNull('completed_at')
            ->when($user->isClient(), fn ($q) => $q->where('flag', 'external'))
            ->whereNotNull('end_date')->orderBy('end_date')->limit(5)->get();

        $activities = Activity::with(['user', 'project'])->whereIn('project_id', $ids)->latest()->limit(12)->get();

        $projects = $projects->each(fn ($p) => $p->progress_cache = $p->progress)->sortByDesc('updated_at')->take(6);

        return view('dashboard', compact('stats', 'myTasks', 'milestones', 'activities', 'projects'));
    }

    public function myWork(Request $request)
    {
        $user = $this->me();
        $show = in_array($request->query('show'), ['open', 'closed', 'created'], true) ? $request->query('show') : 'open';
        $ids = Project::visibleTo($user)->where('is_template', false)->pluck('projects.id');

        $q = Task::with(['project', 'status', 'assignees', 'tags'])->whereIn('project_id', $ids);
        if ($user->isClient()) {
            $q->whereHas('list', fn ($l) => $l->where('flag', 'external'));
        }
        if ($show === 'created') {
            $q->where('creator_id', $user->id);
        } else {
            $q->whereHas('assignees', fn ($a) => $a->where('users.id', $user->id))
                ->whereHas('status', fn ($s) => $s->where('is_closed', $show === 'closed'));
        }
        $tasks = $q->orderByRaw('due_date is null')->orderBy('due_date')->get();

        $groups = [
            'Overdue' => $tasks->filter(fn ($t) => $show !== 'closed' && $t->is_overdue),
            'Today' => $tasks->filter(fn ($t) => $show !== 'closed' && ! $t->is_overdue && $t->due_date?->isToday()),
            'Upcoming' => $tasks->filter(fn ($t) => $show !== 'closed' && ! $t->is_overdue && $t->due_date && ! $t->due_date->isToday()),
            'No due date' => $tasks->filter(fn ($t) => $show !== 'closed' && ! $t->due_date),
        ];
        if ($show === 'closed') {
            $groups = ['Closed' => $tasks];
        } elseif ($show === 'created') {
            $groups = ['Created by me' => $tasks];
        }

        return view('my-work', compact('groups', 'show'));
    }
}
