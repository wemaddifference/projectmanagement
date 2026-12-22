<?php

namespace App\Http\Controllers\Api;

use App\Http\Api\Serializer;
use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeLog;
use App\Models\Timer;
use Illuminate\Http\Request;

class TimeController extends Controller
{
    private function timerJson(?Timer $t): ?array
    {
        return $t ? ['started_at' => $t->started_at->toIso8601String(), 'notes' => $t->notes, 'project' => ['id' => $t->project->id, 'name' => $t->project->name],
            'task' => $t->loggable instanceof Task ? ['id' => $t->loggable->id, 'name' => $t->loggable->name] : null] : null;
    }

    public function current()
    {
        $this->requireStaff();

        return response()->json(['timer' => $this->timerJson($this->me()->timer()->with(['project', 'loggable'])->first())]);
    }

    public function start(Request $request)
    {
        $this->requireStaff();
        $user = $this->me();
        $d = $request->validate(['project_id' => 'required|integer', 'task_id' => 'nullable|integer', 'notes' => 'nullable|string|max:250']);
        $project = Project::visibleTo($user)->findOrFail($d['project_id']);
        abort_unless($project->canContribute($user), 403);
        if ($user->timer()->exists()) {
            return response()->json(['message' => 'A timer is already running. Stop it first.'], 422);
        }
        $task = ! empty($d['task_id']) ? $project->tasks()->find($d['task_id']) : null;
        $timer = new Timer(['notes' => $d['notes'] ?? null, 'started_at' => now()]);
        $timer->user_id = $user->id;
        $timer->project_id = $project->id;
        if ($task) {
            $timer->loggable()->associate($task);
        }
        $timer->save();

        return response()->json(['timer' => $this->timerJson($timer->load(['project', 'loggable']))], 201);
    }

    public function stop()
    {
        $this->requireStaff();
        $user = $this->me();
        $timer = $user->timer()->first();
        if (! $timer) {
            return response()->json(['message' => 'No timer is running.'], 422);
        }
        $minutes = min(1440, max(1, (int) ceil($timer->started_at->diffInSeconds(now()) / 60)));
        $log = new TimeLog(['log_date' => today(), 'minutes' => $minutes, 'notes' => $timer->notes, 'billable' => $timer->loggable instanceof Task ? $timer->loggable->billable : true]);
        $log->project_id = $timer->project_id;
        $log->user_id = $user->id;
        if ($timer->loggable) {
            $log->loggable()->associate($timer->loggable);
        }
        $log->save();
        $timer->delete();

        return response()->json(['log' => Serializer::timeLog($log->load('user'))]);
    }

    public function discard()
    {
        $this->me()->timer()->delete();

        return response()->json(['ok' => true]);
    }

    public function log(Request $request, Project $project)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $d = $request->validate(['duration' => 'required|string|max:20', 'log_date' => 'nullable|date', 'notes' => 'nullable|string|max:250', 'task_id' => 'nullable|integer', 'billable' => 'nullable|boolean']);
        $minutes = TimeLog::parseDuration($d['duration']);
        if (! $minutes || $minutes > 1440) {
            return response()->json(['message' => 'Enter a duration like 1:30, 1.5, 90m or 2h 15m (max 24h).', 'errors' => ['duration' => ['Invalid duration.']]], 422);
        }
        $task = ! empty($d['task_id']) ? $project->tasks()->find($d['task_id']) : null;
        $log = new TimeLog(['log_date' => $d['log_date'] ?? today(), 'minutes' => $minutes, 'notes' => $d['notes'] ?? null, 'billable' => $d['billable'] ?? ($task?->billable ?? true)]);
        $log->project_id = $project->id;
        $log->user_id = $this->me()->id;
        if ($task) {
            $log->loggable()->associate($task);
        }
        $log->save();

        return response()->json(['log' => Serializer::timeLog($log->load('user'))], 201);
    }
}
