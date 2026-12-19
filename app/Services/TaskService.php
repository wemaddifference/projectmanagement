<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Project;
use App\Models\Tag;
use App\Models\Task;
use App\Models\TaskStatus;
use App\Models\User;
use App\Notifications\ProjectNotification;
use Illuminate\Support\Carbon;

class TaskService
{
    public function create(Project $project, User $actor, array $data, array $assigneeIds = [], array $tagNames = []): Task
    {
        $status = isset($data['status_id'])
            ? $project->statuses()->find($data['status_id'])
            : $project->openStatus();
        $status ??= $project->openStatus();

        $task = new Task($data);
        $task->project_id = $project->id;
        $task->creator_id = $actor->id;
        $task->number = $project->nextNumber('task_seq');
        $task->position = (int) Task::where('project_id', $project->id)->max('position') + 1;
        if ($status) {
            $task->applyStatus($status);
        }
        $task->save();

        $this->syncPeople($task, $assigneeIds, $actor);
        $this->syncTags($task, $tagNames, $project);
        Activity::record($project, $actor, $task, 'created', "created task {$task->key_label} {$task->name}", route('projects.tasks.show', [$project, $task]));

        return $task;
    }

    public function update(Task $task, User $actor, array $data, ?array $assigneeIds = null, ?array $tagNames = null): Task
    {
        $task->fill($data);
        if (array_key_exists('status_id', $data) && $data['status_id']) {
            $status = $task->project->statuses()->find($data['status_id']);
            if ($status) {
                $this->setStatus($task, $status, $actor, false);
            }
        }
        $task->save();

        if ($assigneeIds !== null) {
            $this->syncPeople($task, $assigneeIds, $actor);
        }
        if ($tagNames !== null) {
            $this->syncTags($task, $tagNames, $task->project);
        }
        Activity::record($task->project, $actor, $task, 'updated', "updated task {$task->key_label}", route('projects.tasks.show', [$task->project, $task]));

        return $task;
    }

    public function setStatus(Task $task, TaskStatus $status, User $actor, bool $save = true): void
    {
        $wasClosed = $task->is_closed;
        $task->applyStatus($status);
        if ($save) {
            $task->save();
            $task->load('status');
        }
        $nowClosed = (bool) $status->is_closed;
        if ($save && $nowClosed && ! $wasClosed) {
            Activity::record($task->project, $actor, $task, 'closed', "closed task {$task->key_label}", route('projects.tasks.show', [$task->project, $task]));
            $this->spawnRecurrence($task, $actor);
            ProjectNotification::send($task->assignees, $actor, "{$actor->name} completed {$task->key_label} {$task->name}", route('projects.tasks.show', [$task->project, $task]), 'check');
        }
    }

    /** When a recurring task closes, create the next occurrence. */
    public function spawnRecurrence(Task $task, User $actor): ?Task
    {
        if (! $task->recurrence || ! $task->due_date) {
            return null;
        }
        $next = match ($task->recurrence) {
            'daily' => $task->due_date->copy()->addDay(),
            'weekly' => $task->due_date->copy()->addWeek(),
            'monthly' => $task->due_date->copy()->addMonthNoOverflow(),
            'yearly' => $task->due_date->copy()->addYearNoOverflow(),
            default => null,
        };
        if (! $next || ($task->recurrence_until && $next->gt($task->recurrence_until))) {
            return null;
        }
        $shift = $task->start_date && $task->due_date ? $task->start_date->diffInDays($task->due_date) : 0;

        $new = $this->create($task->project, $actor, [
            'task_list_id' => $task->task_list_id,
            'parent_id' => $task->parent_id,
            'name' => $task->name,
            'description' => $task->description,
            'priority' => $task->priority,
            'estimated_hours' => $task->estimated_hours,
            'billable' => $task->billable,
            'recurrence' => $task->recurrence,
            'recurrence_until' => $task->recurrence_until,
            'due_date' => $next,
            'start_date' => $task->start_date ? $next->copy()->subDays($shift) : null,
        ], $task->assignees->pluck('id')->all(), $task->tags->pluck('name')->all());

        return $new;
    }

    /** Assign only non-client project members. */
    public function syncPeople(Task $task, array $ids, User $actor): void
    {
        $valid = $task->project->members()->wherePivotIn('role', ['manager', 'member'])
            ->whereIn('users.id', $ids)->pluck('users.id')->all();
        $changes = $task->assignees()->sync($valid);
        if (! empty($changes['attached'])) {
            ProjectNotification::send(
                User::whereIn('id', $changes['attached'])->get(), $actor,
                "{$actor->name} assigned you {$task->key_label} {$task->name}",
                route('projects.tasks.show', [$task->project_id, $task->id]), 'user'
            );
        }
    }

    public function syncTags(Task $task, array $names, Project $project): void
    {
        $ids = [];
        foreach (array_unique(array_filter(array_map('trim', $names))) as $name) {
            $ids[] = Tag::firstOrCreate(['portal_id' => $project->portal_id, 'name' => mb_substr($name, 0, 40)])->id;
        }
        $task->tags()->sync($ids);
    }
}
