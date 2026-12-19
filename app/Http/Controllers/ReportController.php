<?php

namespace App\Http\Controllers;

use App\Models\Bug;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeLog;
use App\Models\User;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function project(Project $project)
    {
        $this->requireStaff();
        $project->load('statuses');
        $tasks = $project->tasks()->with(['status', 'assignees'])->get();

        $byStatus = $project->statuses->map(fn ($s) => ['name' => $s->name, 'color' => $s->color, 'count' => $tasks->where('status_id', $s->id)->count()]);
        $byPriority = collect(Task::PRIORITIES)->map(fn ($l, $k) => ['name' => $l, 'count' => $tasks->where('priority', $k)->count()]);
        $byAssignee = $project->members->map(fn ($m) => [
            'user' => $m,
            'open' => $tasks->filter(fn ($t) => ! $t->is_closed && $t->assignees->contains('id', $m->id))->count(),
            'closed' => $tasks->filter(fn ($t) => $t->is_closed && $t->assignees->contains('id', $m->id))->count(),
        ]);
        $logs = $project->timeLogs()->with('user')->get();
        $byUserTime = $logs->groupBy('user_id')->map(fn ($r) => [
            'user' => $r->first()->user, 'minutes' => (int) $r->sum('minutes'),
            'billable' => (int) $r->where('billable', true)->sum('minutes'),
        ])->values();
        $estimated = (float) $tasks->sum('estimated_hours');
        $logged = round($logs->sum('minutes') / 60, 1);
        $billableAmount = round($logs->where('billable', true)->sum('minutes') / 60 * $project->hourly_rate, 2);
        $expenseTotal = (float) $project->expenses()->sum('amount');
        $bugStats = [
            'open' => $project->bugs()->where('status', '!=', 'closed')->count(),
            'closed' => $project->bugs()->where('status', 'closed')->count(),
        ];
        $bugsBySeverity = collect(Bug::SEVERITIES)->map(fn ($l, $k) => ['name' => $l, 'count' => $project->bugs()->where('severity', $k)->count()]);

        return view('reports.project', compact('project', 'byStatus', 'byPriority', 'byAssignee', 'byUserTime', 'estimated', 'logged', 'billableAmount', 'expenseTotal', 'bugStats', 'bugsBySeverity', 'tasks'));
    }

    public function export(Project $project, string $type)
    {
        $this->requireStaff();
        $this->requireManage($project);
        abort_unless(in_array($type, ['tasks', 'bugs', 'timelogs'], true), 404);

        $rows = match ($type) {
            'tasks' => [['Key', 'Name', 'Status', 'Priority', 'Assignees', 'Start', 'Due', 'Estimated hrs', '% complete'],
                ...$project->tasks()->with(['status', 'assignees', 'project'])->orderBy('number')->get()->map(fn ($t) => [
                    $t->key_label, $t->name, $t->status?->name, $t->priority, $t->assignees->pluck('name')->join('; '),
                    $t->start_date?->format('Y-m-d'), $t->due_date?->format('Y-m-d'), $t->estimated_hours, $t->percent_complete,
                ])->all()],
            'bugs' => [['Key', 'Title', 'Severity', 'Status', 'Assignee', 'Reporter', 'Due'],
                ...$project->bugs()->with(['assignee', 'reporter', 'project'])->orderBy('number')->get()->map(fn ($b) => [
                    $b->key_label, $b->title, $b->severity, $b->status, $b->assignee?->name, $b->reporter?->name, $b->due_date?->format('Y-m-d'),
                ])->all()],
            'timelogs' => [['Date', 'User', 'Item', 'Hours', 'Billable', 'Approval', 'Notes'],
                ...$project->timeLogs()->with(['user', 'loggable'])->orderBy('log_date')->get()->map(fn ($l) => [
                    $l->log_date->format('Y-m-d'), $l->user->name, $l->loggable?->name ?? $l->loggable?->title,
                    round($l->minutes / 60, 2), $l->billable ? 'yes' : 'no', $l->approval, $l->notes,
                ])->all()],
        };

        $name = "{$project->key}-{$type}-".now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            foreach ($rows as $i => $row) {
                fputcsv($out, $i === 0 ? $row : array_map(fn ($v) => $this->csvSafe($v), $row));
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv']);
    }

    public function portal()
    {
        $user = $this->me();
        abort_unless(in_array($user->role, ['admin', 'manager'], true), 403);
        $projects = Project::visibleTo($user)->where('is_template', false)->get();
        $ids = $projects->pluck('id');

        $users = User::where('portal_id', $user->portal_id)->where('active', true)->where('role', '!=', 'client')->orderBy('name')->get();
        $weekStart = now()->startOfWeek();
        $weekEnd = now()->endOfWeek();
        $workload = $users->map(function ($u) use ($ids, $weekStart, $weekEnd) {
            $open = Task::whereIn('project_id', $ids)->whereHas('assignees', fn ($q) => $q->where('users.id', $u->id))
                ->whereHas('status', fn ($q) => $q->where('is_closed', false));
            $est = (float) (clone $open)->sum('estimated_hours');
            $logged = TimeLog::where('user_id', $u->id)->whereIn('project_id', $ids)->whereBetween('log_date', [$weekStart, $weekEnd])->sum('minutes') / 60;

            return ['user' => $u, 'open' => (clone $open)->count(), 'estimated' => $est, 'logged' => round($logged, 1),
                'overdue' => (clone $open)->whereDate('due_date', '<', today())->count(), 'capacity' => $u->weekly_capacity];
        });

        $summary = $projects->map(fn ($p) => [
            'project' => $p, 'progress' => $p->progress,
            'open' => $p->tasks()->whereHas('status', fn ($q) => $q->where('is_closed', false))->count(),
            'hours' => round($p->timeLogs()->sum('minutes') / 60, 1),
            'expenses' => (float) $p->expenses()->sum('amount'),
        ]);

        return view('reports.portal', compact('workload', 'summary'));
    }
}
