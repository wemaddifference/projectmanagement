<?php

namespace App\Http\Api;

use App\Models\Bug;
use App\Models\Crm\Deal;
use App\Models\Crm\Lead;
use App\Models\Crm\Stage;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskStatus;
use App\Models\User;

/** Turns models into the JSON shapes the mobile apps consume. */
class Serializer
{
    public static function user(?User $u): ?array
    {
        return $u ? ['id' => $u->id, 'name' => $u->name, 'initials' => $u->initials, 'color' => $u->color, 'email' => $u->email, 'role' => $u->role, 'role_label' => $u->role_label, 'job_title' => $u->job_title] : null;
    }

    public static function person(?User $u): ?array
    {
        return $u ? ['id' => $u->id, 'name' => $u->name, 'initials' => $u->initials, 'color' => $u->color] : null;
    }

    public static function status(?TaskStatus $s): ?array
    {
        return $s ? ['id' => $s->id, 'name' => $s->name, 'color' => $s->color, 'is_closed' => (bool) $s->is_closed] : null;
    }

    public static function project(Project $p, bool $withProgress = true): array
    {
        $row = ['id' => $p->id, 'name' => $p->name, 'key' => $p->key, 'color' => $p->color, 'status' => $p->status, 'status_label' => $p->status_label,
            'description' => $p->description, 'start_date' => $p->start_date?->toDateString(), 'end_date' => $p->end_date?->toDateString(), 'owner' => self::person($p->owner)];
        if ($withProgress) {
            $row['progress'] = $p->progress;
        }

        return $row;
    }

    public static function task(Task $t, bool $withProject = false): array
    {
        $row = [
            'id' => $t->id, 'key' => $t->key_label, 'number' => $t->number, 'name' => $t->name, 'description' => $t->description, 'priority' => $t->priority,
            'status' => self::status($t->status), 'is_closed' => $t->is_closed, 'is_overdue' => $t->is_overdue,
            'start_date' => $t->start_date?->toDateString(), 'due_date' => $t->due_date?->toDateString(), 'estimated_hours' => $t->estimated_hours,
            'percent_complete' => $t->percent_complete, 'billable' => $t->billable, 'parent_id' => $t->parent_id,
            'list' => $t->list ? ['id' => $t->list->id, 'name' => $t->list->name] : null,
            'assignees' => $t->assignees->map(fn ($u) => self::person($u))->values(), 'tags' => $t->tags->pluck('name')->values(),
        ];
        if ($withProject) {
            $row['project'] = ['id' => $t->project->id, 'name' => $t->project->name, 'key' => $t->project->key, 'color' => $t->project->color];
        }

        return $row;
    }

    public static function comment($c): array
    {
        return ['id' => $c->id, 'body' => $c->body, 'user' => self::person($c->user), 'created_at' => $c->created_at->toIso8601String()];
    }

    public static function timeLog($l): array
    {
        return ['id' => $l->id, 'date' => $l->log_date->toDateString(), 'minutes' => $l->minutes, 'notes' => $l->notes, 'billable' => $l->billable, 'approval' => $l->approval, 'user' => self::person($l->user)];
    }

    public static function stage(Stage $s): array
    {
        return ['id' => $s->id, 'name' => $s->name, 'probability' => $s->probability, 'type' => $s->type];
    }

    public static function lead(Lead $l): array
    {
        return ['id' => $l->id, 'name' => $l->full_name, 'first_name' => $l->first_name, 'last_name' => $l->last_name, 'company' => $l->company, 'email' => $l->email, 'phone' => $l->phone,
            'job_title' => $l->job_title, 'status' => $l->status, 'rating' => $l->rating, 'source' => $l->source, 'estimated_value' => $l->estimated_value, 'description' => $l->description,
            'owner' => self::person($l->owner), 'created_at' => $l->created_at->toIso8601String()];
    }

    public static function deal(Deal $d): array
    {
        return ['id' => $d->id, 'name' => $d->name, 'amount' => $d->amount, 'expected_close_date' => $d->expected_close_date?->toDateString(), 'is_overdue' => $d->is_overdue,
            'stage' => $d->stage ? self::stage($d->stage) : null, 'account' => $d->account ? ['id' => $d->account->id, 'name' => $d->account->name] : null,
            'contact' => $d->contact ? ['id' => $d->contact->id, 'name' => $d->contact->full_name] : null, 'owner' => self::person($d->owner), 'description' => $d->description,
            'project_id' => $d->project_id];
    }

    public static function bug(Bug $b): array
    {
        return ['id' => $b->id, 'key' => $b->key_label, 'title' => $b->title, 'severity' => $b->severity, 'status' => $b->status, 'assignee' => self::person($b->assignee), 'due_date' => $b->due_date?->toDateString()];
    }
}
