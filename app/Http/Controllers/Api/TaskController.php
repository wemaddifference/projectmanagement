<?php

namespace App\Http\Controllers\Api;

use App\Http\Api\Serializer;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function __construct(private TaskService $tasks)
    {
    }

    private function rules(): array
    {
        return [
            'name' => 'sometimes|required|string|max:250', 'description' => 'nullable|string|max:10000', 'task_list_id' => 'nullable|integer',
            'status_id' => 'nullable|integer', 'priority' => 'nullable|in:none,low,medium,high', 'start_date' => 'nullable|date',
            'due_date' => 'nullable|date|after_or_equal:start_date', 'estimated_hours' => 'nullable|numeric|min:0|max:9999',
            'assignees' => 'nullable|array', 'assignees.*' => 'integer',
        ];
    }

    private function clean(Project $project, array $d): array
    {
        if (array_key_exists('task_list_id', $d)) {
            $d['task_list_id'] = $project->taskLists()->where('id', $d['task_list_id'] ?? 0)->value('id');
        }
        if (array_key_exists('status_id', $d)) {
            $d['status_id'] = $project->statuses()->where('id', $d['status_id'] ?? 0)->value('id');
            if (! $d['status_id']) {
                unset($d['status_id']);
            }
        }
        if (array_key_exists('priority', $d) && $d['priority'] === null) {
            $d['priority'] = 'none';
        }
        if (array_key_exists('estimated_hours', $d)) {
            $d['estimated_hours'] = $d['estimated_hours'] ?? 0;
        }
        unset($d['assignees']);

        return $d;
    }

    private function writable(Project $project): void
    {
        $this->requireContribute($project);
        $this->requireStaff();
    }

    public function index(Request $request, Project $project)
    {
        $user = $this->me();
        $q = $project->tasks()->with(['project', 'status', 'assignees', 'tags', 'list'])->whereNull('parent_id');
        if ($user->isClient()) {
            $q->whereHas('list', fn ($l) => $l->where('flag', 'external'));
        }
        if ($request->query('assignee') === 'me') {
            $q->whereHas('assignees', fn ($a) => $a->where('users.id', $user->id));
        }
        if ($request->filled('status')) {
            $q->where('status_id', $request->query('status'));
        }
        if ($request->query('show') === 'open') {
            $q->whereHas('status', fn ($s) => $s->where('is_closed', false));
        }
        if ($request->filled('q')) {
            $q->where('name', 'like', '%'.$request->query('q').'%');
        }

        return response()->json(['tasks' => $q->orderBy('position')->orderBy('id')->limit(500)->get()->map(fn ($t) => Serializer::task($t))->values()]);
    }

    public function store(Request $request, Project $project)
    {
        $this->writable($project);
        $d = $request->validate(['name' => 'required|string|max:250'] + $this->rules());
        $task = $this->tasks->create($project, $this->me(), $this->clean($project, $d), $d['assignees'] ?? []);
        $task->load(['project', 'status', 'assignees', 'tags', 'list']);

        return response()->json(['task' => Serializer::task($task)], 201);
    }

    public function show(Project $project, Task $task)
    {
        $this->assertVisibleToUser($task);
        $task->load(['project', 'status', 'assignees', 'tags', 'list', 'subtasks.status', 'subtasks.assignees', 'subtasks.tags', 'subtasks.list',
            'comments.user', 'dependencies.status', 'timeLogs.user']);
        $user = $this->me();

        return response()->json(['task' => Serializer::task($task) + [
            'subtasks' => $task->subtasks->map(fn ($s) => Serializer::task($s))->values(),
            'comments' => $task->comments->map(fn ($c) => Serializer::comment($c))->values(),
            'blocked_by' => $task->dependencies->map(fn ($d) => ['id' => $d->id, 'name' => $d->name, 'is_closed' => $d->is_closed])->values(),
            'time_logs' => $user->isClient() ? [] : $task->timeLogs->sortByDesc('log_date')->map(fn ($l) => Serializer::timeLog($l))->values(),
            'logged_minutes' => $user->isClient() ? 0 : (int) $task->timeLogs->sum('minutes'),
            'can_edit' => $project->canContribute($user) && ! $user->isClient(),
        ]]);
    }

    public function update(Request $request, Project $project, Task $task)
    {
        $this->writable($project);
        $d = $request->validate($this->rules());
        $this->tasks->update($task, $this->me(), $this->clean($project, $d), $request->has('assignees') ? ($d['assignees'] ?? []) : null);
        $task->load(['project', 'status', 'assignees', 'tags', 'list']);

        return response()->json(['task' => Serializer::task($task->fresh(['project', 'status', 'assignees', 'tags', 'list']))]);
    }

    public function toggle(Project $project, Task $task)
    {
        $this->writable($project);
        $status = $task->is_closed ? $project->openStatus() : $project->closedStatus();
        if (! $task->is_closed && $task->isBlocked()) {
            return response()->json(['message' => 'This task is blocked by an unfinished dependency.'], 422);
        }
        if ($status) {
            $this->tasks->setStatus($task, $status, $this->me());
        }

        return response()->json(['task' => Serializer::task($task->fresh(['project', 'status', 'assignees', 'tags', 'list']))]);
    }

    public function destroy(Project $project, Task $task)
    {
        $this->writable($project);
        $task->delete();

        return response()->json(['ok' => true]);
    }
}
