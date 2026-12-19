<?php

namespace App\Http\Controllers;

use App\Models\Bug;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeLog;
use App\Models\Timer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TimeLogController extends Controller
{
    /** Resolve a loggable (task|bug) inside the project from "task:12" style input. */
    private function loggable(Project $project, ?string $ref)
    {
        if (! $ref || ! str_contains($ref, ':')) {
            return null;
        }
        [$type, $id] = explode(':', $ref, 2);

        return match ($type) {
            'task' => $project->tasks()->find($id),
            'bug' => $project->bugs()->find($id),
            default => null,
        };
    }

    public function index(Request $request, Project $project)
    {
        $this->requireStaff();
        $user = $this->me();
        $manager = $project->canManage($user);
        $weekStart = $request->filled('week') ? Carbon::parse($request->query('week'))->startOfWeek() : now()->startOfWeek();
        $weekEnd = $weekStart->copy()->endOfWeek();

        $q = $project->timeLogs()->with(['user', 'loggable'])->whereBetween('log_date', [$weekStart, $weekEnd]);
        if (! $manager) {
            $q->where('user_id', $user->id);
        }
        $logs = $q->orderByDesc('log_date')->orderByDesc('id')->get();

        $days = collect(range(0, 6))->map(fn ($i) => $weekStart->copy()->addDays($i));
        $matrix = $logs->groupBy('user_id')->map(function ($rows) use ($days) {
            return [
                'user' => $rows->first()->user,
                'days' => $days->map(fn ($d) => (int) $rows->filter(fn ($r) => $r->log_date->isSameDay($d))->sum('minutes')),
                'total' => (int) $rows->sum('minutes'),
            ];
        })->values();

        $tasks = $project->tasks()->orderBy('number')->get(['id', 'number', 'name']);
        $bugs = $project->bugs()->orderBy('number')->get(['id', 'number', 'title']);

        return view('timelogs.index', compact('project', 'logs', 'matrix', 'days', 'weekStart', 'weekEnd', 'manager', 'tasks', 'bugs'));
    }

    public function mine(Request $request)
    {
        $this->requireStaff();
        $user = $this->me();
        $weekStart = $request->filled('week') ? Carbon::parse($request->query('week'))->startOfWeek() : now()->startOfWeek();
        $weekEnd = $weekStart->copy()->endOfWeek();
        $logs = TimeLog::with(['project', 'loggable'])->where('user_id', $user->id)
            ->whereBetween('log_date', [$weekStart, $weekEnd])->orderByDesc('log_date')->get();
        $days = collect(range(0, 6))->map(fn ($i) => $weekStart->copy()->addDays($i));
        $projects = Project::visibleTo($user)->where('is_template', false)->where('is_archived', false)->orderBy('name')->get();

        return view('timelogs.mine', compact('logs', 'days', 'weekStart', 'weekEnd', 'projects'));
    }

    public function store(Request $request, Project $project)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $d = $request->validate([
            'log_date' => 'required|date', 'duration' => 'required|string|max:20', 'notes' => 'nullable|string|max:250',
            'billable' => 'nullable|boolean', 'loggable' => 'nullable|string|max:30',
        ]);
        $minutes = TimeLog::parseDuration($d['duration']);
        if (! $minutes || $minutes < 1 || $minutes > 1440) {
            return back()->withErrors(['duration' => 'Enter a duration like 1:30, 1.5, 90m or 2h 15m (max 24h).'])->withInput();
        }
        $target = $this->loggable($project, $d['loggable'] ?? null);
        $log = new TimeLog([
            'log_date' => $d['log_date'], 'minutes' => $minutes, 'notes' => $d['notes'] ?? null,
            'billable' => $request->boolean('billable'),
        ]);
        $log->project_id = $project->id;
        $log->user_id = $this->me()->id;
        if ($target) {
            $log->loggable()->associate($target);
        }
        $log->save();

        return back()->with('success', 'Time logged: '.TimeLog::format($minutes));
    }

    public function update(Request $request, Project $project, TimeLog $timeLog)
    {
        $this->requireStaff();
        abort_unless($timeLog->user_id === $this->me()->id || $project->canManage($this->me()), 403);
        abort_if($timeLog->invoice_id, 422, 'This log is already invoiced.');
        $d = $request->validate([
            'log_date' => 'required|date', 'duration' => 'required|string|max:20', 'notes' => 'nullable|string|max:250',
        ]);
        $minutes = TimeLog::parseDuration($d['duration']);
        if (! $minutes || $minutes > 1440) {
            return back()->withErrors(['duration' => 'Invalid duration.']);
        }
        $timeLog->update(['log_date' => $d['log_date'], 'minutes' => $minutes, 'notes' => $d['notes'] ?? null, 'billable' => $request->boolean('billable')]);

        return back()->with('success', 'Time log updated.');
    }

    public function destroy(Project $project, TimeLog $timeLog)
    {
        $this->requireStaff();
        abort_unless($timeLog->user_id === $this->me()->id || $project->canManage($this->me()), 403);
        abort_if($timeLog->invoice_id, 422, 'This log is already invoiced.');
        $timeLog->delete();

        return back()->with('success', 'Time log deleted.');
    }

    public function approve(Request $request, Project $project, TimeLog $timeLog)
    {
        $this->requireManage($project);
        $d = $request->validate(['approval' => 'required|in:approved,rejected,pending']);
        $timeLog->update($d);

        return back();
    }

    // ---- timer ----
    public function startTimer(Request $request)
    {
        $this->requireStaff();
        $user = $this->me();
        $d = $request->validate(['project_id' => 'required|integer', 'loggable' => 'nullable|string|max:30', 'notes' => 'nullable|string|max:250']);
        $project = Project::visibleTo($user)->findOrFail($d['project_id']);
        abort_unless($project->canContribute($user), 403);
        if ($user->timer()->exists()) {
            return back()->with('error', 'A timer is already running. Stop it first.');
        }
        $target = $this->loggable($project, $d['loggable'] ?? null);
        $timer = new Timer(['notes' => $d['notes'] ?? null, 'started_at' => now()]);
        $timer->user_id = $user->id;
        $timer->project_id = $project->id;
        if ($target) {
            $timer->loggable()->associate($target);
        }
        $timer->save();

        return back()->with('success', 'Timer started.');
    }

    public function stopTimer(Request $request)
    {
        $user = $this->me();
        $timer = $user->timer()->first();
        if (! $timer) {
            return back()->with('error', 'No timer is running.');
        }
        $minutes = max(1, (int) ceil($timer->started_at->diffInSeconds(now()) / 60));
        $log = new TimeLog([
            'log_date' => today(), 'minutes' => min($minutes, 1440), 'notes' => $timer->notes,
            'billable' => $timer->loggable instanceof Task ? $timer->loggable->billable : true,
        ]);
        $log->project_id = $timer->project_id;
        $log->user_id = $user->id;
        if ($timer->loggable) {
            $log->loggable()->associate($timer->loggable);
        }
        $log->save();
        $timer->delete();

        return back()->with('success', 'Timer stopped: '.TimeLog::format($log->minutes).' logged.');
    }

    public function discardTimer()
    {
        $this->me()->timer()->delete();

        return back()->with('success', 'Timer discarded.');
    }
}
