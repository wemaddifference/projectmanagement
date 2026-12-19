<?php

namespace App\Http\Controllers;

use App\Models\Bug;
use App\Models\Event;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CalendarController extends Controller
{
    public function index(Request $request)
    {
        $ids = Project::visibleTo($this->me())->where('is_template', false)->pluck('projects.id');

        return $this->render($request, $ids, null);
    }

    public function project(Request $request, Project $project)
    {
        return $this->render($request, collect([$project->id]), $project);
    }

    private function render(Request $request, $ids, ?Project $project)
    {
        $user = $this->me();
        try {
            $month = $request->filled('month') ? Carbon::createFromFormat('Y-m', $request->query('month'))->startOfMonth() : now()->startOfMonth();
        } catch (\Throwable) {
            $month = now()->startOfMonth();
        }
        $start = $month->copy()->startOfWeek();
        $end = $month->copy()->endOfMonth()->endOfWeek();
        $client = $user->isClient();

        $items = [];
        $push = function ($date, array $row) use (&$items) {
            if ($date) {
                $items[$date->format('Y-m-d')][] = $row;
            }
        };

        Task::with(['project', 'status'])->whereIn('project_id', $ids)->whereBetween('due_date', [$start, $end])
            ->when($client, fn ($q) => $q->whereHas('list', fn ($l) => $l->where('flag', 'external')))->get()
            ->each(fn ($t) => $push($t->due_date, [
                'type' => 'task', 'title' => $t->name, 'color' => $t->is_closed ? '#22c55e' : $t->project->color,
                'url' => route('projects.tasks.show', [$t->project_id, $t->id]), 'done' => $t->is_closed, 'project' => $t->project->name,
            ]));

        if (! $client) {
            Bug::with('project')->whereIn('project_id', $ids)->whereBetween('due_date', [$start, $end])->get()
                ->each(fn ($b) => $push($b->due_date, [
                    'type' => 'bug', 'title' => $b->title, 'color' => '#ef4444',
                    'url' => route('projects.bugs.show', [$b->project_id, $b->id]), 'done' => ! $b->is_open, 'project' => $b->project->name,
                ]));
        }

        Milestone::with('project')->whereIn('project_id', $ids)->whereBetween('end_date', [$start, $end])
            ->when($client, fn ($q) => $q->where('flag', 'external'))->get()
            ->each(fn ($m) => $push($m->end_date, [
                'type' => 'milestone', 'title' => $m->name, 'color' => '#f59e0b',
                'url' => route('projects.milestones.index', $m->project_id), 'done' => (bool) $m->completed_at, 'project' => $m->project->name,
            ]));

        $events = Event::with(['attendees', 'project'])->where('portal_id', $user->portal_id)
            ->where(fn ($q) => $q->whereIn('project_id', $ids)->orWhereNull('project_id'))
            ->when($project, fn ($q) => $q->where('project_id', $project->id))
            ->whereBetween('start_at', [$start, $end->copy()->endOfDay()])->get();
        foreach ($events as $e) {
            $push($e->start_at, [
                'type' => 'event', 'title' => $e->title, 'color' => $e->color, 'url' => null, 'done' => false,
                'project' => $e->project?->name, 'event' => $e,
            ]);
        }

        $projects = Project::visibleTo($user)->where('is_template', false)->orderBy('name')->get();
        $users = \App\Models\User::where('portal_id', $user->portal_id)->where('active', true)->orderBy('name')->get();

        return view('calendar.index', compact('items', 'month', 'start', 'end', 'project', 'projects', 'users'));
    }
}
