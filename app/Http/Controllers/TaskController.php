<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\TaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TaskController extends Controller
{
    public function __construct(private TaskService $tasks)
    {
    }

    private function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:250',
            'description' => 'nullable|string|max:10000',
            'task_list_id' => 'nullable|integer',
            'parent_id' => 'nullable|integer',
            'status_id' => 'nullable|integer',
            'priority' => 'nullable|in:none,low,medium,high',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:start_date',
            'estimated_hours' => 'nullable|numeric|min:0|max:9999',
            'percent_complete' => 'nullable|integer|min:0|max:100',
            'billable' => 'nullable|boolean',
            'recurrence' => 'nullable|in:daily,weekly,monthly,yearly',
            'recurrence_until' => 'nullable|date',
            'assignees' => 'nullable|array',
            'tags' => 'nullable|string|max:500',
        ];
    }

    /** Clean a validated payload into model attributes scoped to this project. */
    private function clean(Project $project, array $d): array
    {
        if (array_key_exists('task_list_id', $d)) {
            $d['task_list_id'] = $project->taskLists()->where('id', $d['task_list_id'] ?? 0)->value('id');
        }
        if (array_key_exists('parent_id', $d)) {
            $d['parent_id'] = $project->tasks()->where('id', $d['parent_id'] ?? 0)->value('id');
        }
        if (array_key_exists('status_id', $d)) {
            $d['status_id'] = $project->statuses()->where('id', $d['status_id'] ?? 0)->value('id');
            if (! $d['status_id']) {
                unset($d['status_id']);
            }
        }
        foreach (['priority'] as $k) {
            if (array_key_exists($k, $d) && $d[$k] === null) {
                $d[$k] = 'none';
            }
        }
        if (array_key_exists('estimated_hours', $d)) {
            $d['estimated_hours'] = $d['estimated_hours'] ?? 0;
        }
        if (array_key_exists('percent_complete', $d)) {
            $d['percent_complete'] = $d['percent_complete'] ?? 0;
        }
        unset($d['assignees'], $d['tags']);

        return $d;
    }

    private function tagList(?string $s): array
    {
        return array_filter(array_map('trim', explode(',', (string) $s)));
    }

    private function clientScope($q)
    {
        return $this->me()->isClient() ? $q->whereHas('list', fn ($l) => $l->where('flag', 'external')) : $q;
    }

    public function index(Request $request, Project $project)
    {
        $user = $this->me();
        $view = in_array($request->query('view'), ['list', 'board', 'gantt'], true) ? $request->query('view') : 'list';
        $project->load('statuses');
        $members = $project->members()->where('project_user.role', '!=', 'client')->get();

        $q = $project->tasks()->with(['project', 'status', 'assignees', 'tags', 'list', 'dependencies.status', 'subtasks.status', 'subtasks.assignees', 'subtasks.tags', 'subtasks.dependencies.status', 'subtasks.project'])
            ->withCount('subtasks');
        $this->clientScope($q);

        if ($request->filled('q')) {
            $q->where('name', 'like', '%'.$request->query('q').'%');
        }
        if ($request->filled('assignee')) {
            $a = $request->query('assignee');
            $a === 'me' ? $a = $user->id : $a;
            $a === 'none'
                ? $q->whereDoesntHave('assignees')
                : $q->whereHas('assignees', fn ($x) => $x->where('users.id', $a));
        }
        if ($request->filled('status')) {
            $q->where('status_id', $request->query('status'));
        }
        if ($request->filled('priority')) {
            $q->where('priority', $request->query('priority'));
        }
        if ($request->query('show') === 'open') {
            $q->whereHas('status', fn ($s) => $s->where('is_closed', false));
        } elseif ($request->query('show') === 'overdue') {
            $q->whereDate('due_date', '<', today())->whereHas('status', fn ($s) => $s->where('is_closed', false));
        }

        $all = $q->orderBy('position')->orderBy('id')->get();
        $lists = $project->taskLists()->with('milestone')
            ->when($user->isClient(), fn ($x) => $x->where('flag', 'external'))->get();

        $data = compact('project', 'members', 'lists', 'view') + ['allTasks' => $all];

        if ($view === 'list') {
            $roots = $all->whereNull('parent_id');
            $grouped = $lists->map(fn ($l) => ['list' => $l, 'tasks' => $roots->where('task_list_id', $l->id)->values()]);
            $loose = $roots->whereNull('task_list_id')->values();
            $data += ['grouped' => $grouped, 'loose' => $loose];
        } elseif ($view === 'board') {
            $data += ['lanes' => $project->statuses->map(fn ($s) => ['status' => $s, 'tasks' => $all->where('status_id', $s->id)->values()])];
        } else {
            $data += $this->gantt($all, $project);
        }

        return view('tasks.index', $data);
    }

    private function gantt($tasks, Project $project): array
    {
        $dated = $tasks->filter(fn ($t) => $t->start_date || $t->due_date)->values();
        $starts = $dated->map(fn ($t) => ($t->start_date ?? $t->due_date))->all();
        $ends = $dated->map(fn ($t) => ($t->due_date ?? $t->start_date))->all();
        $min = $dated->isEmpty() ? today()->subDays(3) : collect($starts)->min()->copy()->subDays(3);
        $max = $dated->isEmpty() ? today()->addDays(30) : collect($ends)->max()->copy()->addDays(5);
        if ($max->diffInDays($min) < 28) {
            $max = $min->copy()->addDays(28);
        }
        $days = (int) $min->diffInDays($max) + 1;
        $dayW = 28;
        $bars = [];
        foreach ($dated as $i => $t) {
            $s = $t->start_date ?? $t->due_date;
            $e = $t->due_date ?? $t->start_date;
            $bars[$t->id] = [
                'task' => $t, 'row' => $i,
                'left' => (int) $min->diffInDays($s) * $dayW,
                'width' => max($dayW, ((int) $s->diffInDays($e) + 1) * $dayW),
            ];
        }
        $arrows = [];
        foreach ($dated as $t) {
            foreach ($t->dependencies as $dep) {
                if (isset($bars[$dep->id], $bars[$t->id])) {
                    $from = $bars[$dep->id];
                    $to = $bars[$t->id];
                    $arrows[] = [
                        'x1' => $from['left'] + $from['width'], 'y1' => $from['row'] * 36 + 18,
                        'x2' => $to['left'], 'y2' => $to['row'] * 36 + 18,
                    ];
                }
            }
        }
        $months = [];
        for ($d = $min->copy(); $d->lte($max); $d->addDay()) {
            $months[$d->format('Y-m')] = ($months[$d->format('Y-m')] ?? ['label' => $d->format('F Y'), 'days' => 0]);
            $months[$d->format('Y-m')]['days']++;
        }

        return [
            'ganttMin' => $min, 'ganttDays' => $days, 'dayW' => $dayW, 'bars' => $bars, 'arrows' => $arrows,
            'ganttMonths' => $months, 'undated' => $tasks->reject(fn ($t) => $t->start_date || $t->due_date)->values(),
            'todayLeft' => today()->between($min, $max) ? (int) $min->diffInDays(today()) * $dayW : null,
            'dated' => $dated,
        ];
    }

    public function store(Request $request, Project $project)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $d = $request->validate(['name' => 'required|string|max:250'] + $this->rules());
        $user = $this->me();
        $task = $this->tasks->create($project, $user, $this->clean($project, $d), $d['assignees'] ?? [], $this->tagList($d['tags'] ?? ''));

        if ($request->expectsJson()) {
            return response()->json(['id' => $task->id]);
        }

        return back()->with('success', "Task {$task->key_label} created.");
    }

    public function show(Project $project, Task $task)
    {
        $this->assertVisibleToUser($task);
        $task->load(['status', 'assignees', 'tags', 'list.milestone', 'creator', 'subtasks.status', 'subtasks.assignees',
            'dependencies.status', 'dependents.status', 'comments.user', 'attachments.user', 'parent', 'timeLogs.user']);
        $members = $project->members()->where('project_user.role', '!=', 'client')->get();
        $lists = $project->taskLists()->get();
        $project->load('statuses');
        $candidates = $project->tasks()->where('id', '!=', $task->id)->orderBy('number')->get(['id', 'number', 'name']);
        $activities = $project->activities()->with('user')->where('subject_type', $task->getMorphClass())->where('subject_id', $task->id)->latest()->limit(15)->get();
        $canContribute = $project->canContribute($this->me());

        return view('tasks.show', compact('project', 'task', 'members', 'lists', 'candidates', 'activities', 'canContribute'));
    }

    public function update(Request $request, Project $project, Task $task)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $d = $request->validate($this->rules());
        $this->tasks->update(
            $task, $this->me(), $this->clean($project, $d),
            $request->has('assignees') || $request->has('_assignees') ? ($d['assignees'] ?? []) : null,
            $request->has('tags') ? $this->tagList($d['tags'] ?? '') : null
        );
        if ($request->expectsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Task updated.');
    }

    public function toggle(Project $project, Task $task)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $status = $task->is_closed ? $project->openStatus() : $project->closedStatus();
        if (! $task->is_closed && $task->isBlocked()) {
            return back()->with('error', 'This task is blocked by an unfinished dependency.');
        }
        if ($status) {
            $this->tasks->setStatus($task, $status, $this->me());
        }

        return back();
    }

    public function move(Request $request, Project $project, Task $task)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $d = $request->validate(['status_id' => 'required|integer']);
        $status = $project->statuses()->findOrFail($d['status_id']);
        if ($status->is_closed && ! $task->is_closed && $task->isBlocked()) {
            return response()->json(['error' => 'Blocked by an unfinished dependency.'], 422);
        }
        $this->tasks->setStatus($task, $status, $this->me());

        return response()->json(['ok' => true]);
    }

    public function duplicate(Project $project, Task $task)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $copy = $this->tasks->create($project, $this->me(), [
            'name' => $task->name.' (copy)', 'description' => $task->description, 'task_list_id' => $task->task_list_id,
            'parent_id' => $task->parent_id, 'priority' => $task->priority, 'start_date' => $task->start_date,
            'due_date' => $task->due_date, 'estimated_hours' => $task->estimated_hours, 'billable' => $task->billable,
        ], $task->assignees->pluck('id')->all(), $task->tags->pluck('name')->all());

        return redirect()->route('projects.tasks.show', [$project, $copy])->with('success', 'Task duplicated.');
    }

    public function destroy(Project $project, Task $task)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $task->delete();
        if (request()->routeIs('projects.tasks.destroy') && str_contains((string) url()->previous(), '/tasks/'.$task->id)) {
            return redirect()->route('projects.tasks.index', $project)->with('success', 'Task deleted.');
        }

        return back()->with('success', 'Task deleted.');
    }

    public function bulk(Request $request, Project $project)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $d = $request->validate([
            'ids' => 'required|array', 'action' => 'required|in:status,assign,priority,list,delete',
            'value' => 'nullable',
        ]);
        $tasks = $project->tasks()->whereIn('id', $d['ids'])->get();
        $user = $this->me();
        foreach ($tasks as $t) {
            switch ($d['action']) {
                case 'status':
                    if ($s = $project->statuses()->find($d['value'])) {
                        if (! ($s->is_closed && $t->isBlocked())) {
                            $this->tasks->setStatus($t, $s, $user);
                        }
                    }
                    break;
                case 'assign':
                    $this->tasks->syncPeople($t, $d['value'] ? [(int) $d['value']] : [], $user);
                    break;
                case 'priority':
                    if (in_array($d['value'], ['none', 'low', 'medium', 'high'], true)) {
                        $t->update(['priority' => $d['value']]);
                    }
                    break;
                case 'list':
                    $t->update(['task_list_id' => $project->taskLists()->where('id', $d['value'] ?? 0)->value('id')]);
                    break;
                case 'delete':
                    $t->delete();
                    break;
            }
        }

        return back()->with('success', count($tasks).' task(s) updated.');
    }

    public function addDependency(Request $request, Project $project, Task $task)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $d = $request->validate(['depends_on_id' => 'required|integer']);
        $dep = $project->tasks()->findOrFail($d['depends_on_id']);
        if ($dep->id === $task->id || $dep->dependsOnTransitively($task->id)) {
            return back()->with('error', 'That dependency would create a circular chain.');
        }
        $task->dependencies()->syncWithoutDetaching([$dep->id]);

        return back()->with('success', 'Dependency added.');
    }

    public function removeDependency(Project $project, Task $task, int $dependency)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $task->dependencies()->detach($dependency);

        return back();
    }
}
