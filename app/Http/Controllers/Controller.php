<?php

namespace App\Http\Controllers;

use App\Models\Bug;
use App\Models\Project;
use App\Models\Task;
use App\Models\Topic;
use App\Models\User;

abstract class Controller
{
    protected function me(): User
    {
        return request()->user();
    }

    protected function requireManage(Project $project): void
    {
        abort_unless($project->canManage($this->me()), 403, 'Only project managers can do this.');
    }

    protected function requireContribute(Project $project): void
    {
        abort_unless($project->canContribute($this->me()), 403, 'Clients have read-only access here.');
    }

    protected function requireStaff(): void
    {
        abort_if($this->me()->isClient(), 403, 'Not available for clients.');
    }

    /** Clients may only touch items belonging to "external" lists. */
    protected function assertVisibleToUser(mixed $model): void
    {
        $user = $this->me();
        if (! $user->isClient()) {
            return;
        }
        if ($model instanceof Task) {
            $model->loadMissing('list');
            abort_unless($model->list && $model->list->flag === 'external', 404);
        } elseif ($model instanceof Bug || $model instanceof Topic) {
            return;
        }
    }

    protected function csvSafe(mixed $v): string
    {
        $s = (string) $v;

        return preg_match('/^[=+\-@\t\r]/', $s) ? "'".$s : $s;
    }
}
