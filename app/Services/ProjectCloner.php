<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ProjectCloner
{
    public function clone(Project $source, User $actor, string $name, string $key, ?Carbon $newStart = null, bool $asTemplate = false, bool $keepAssignees = false): Project
    {
        return DB::transaction(function () use ($source, $actor, $name, $key, $newStart, $asTemplate, $keepAssignees) {
            $shift = ($newStart && $source->start_date) ? $source->start_date->diffInDays($newStart, false) : 0;
            $mv = fn ($d) => $d ? $d->copy()->addDays($shift) : null;

            $p = Project::create([
                'portal_id' => $source->portal_id,
                'project_group_id' => $source->project_group_id,
                'owner_id' => $actor->id,
                'name' => $name,
                'key' => $key,
                'description' => $source->description,
                'status' => 'active',
                'start_date' => $mv($source->start_date),
                'end_date' => $mv($source->end_date),
                'budget' => $source->budget,
                'hourly_rate' => $source->hourly_rate,
                'color' => $source->color,
                'is_template' => $asTemplate,
            ]);
            $p->members()->attach($actor->id, ['role' => 'manager']);

            $statusMap = [];
            foreach ($source->statuses as $s) {
                $statusMap[$s->id] = $p->statuses()->create($s->only(['name', 'color', 'position', 'is_closed']))->id;
            }

            $msMap = [];
            foreach ($source->milestones as $m) {
                $msMap[$m->id] = $p->milestones()->create([
                    'name' => $m->name, 'description' => $m->description, 'flag' => $m->flag,
                    'owner_id' => $actor->id,
                    'start_date' => $mv($m->start_date), 'end_date' => $mv($m->end_date),
                ])->id;
            }

            $listMap = [];
            foreach ($source->taskLists as $l) {
                $listMap[$l->id] = $p->taskLists()->create([
                    'name' => $l->name, 'flag' => $l->flag, 'position' => $l->position,
                    'milestone_id' => $msMap[$l->milestone_id] ?? null,
                ])->id;
            }

            $open = $statusMap[$source->openStatus()?->id] ?? array_values($statusMap)[0] ?? null;
            $taskMap = [];
            $tasks = $source->tasks()->with(['assignees', 'tags'])->orderBy('number')->get();
            foreach ($tasks as $t) {
                $new = new Task($t->only(['name', 'description', 'priority', 'estimated_hours', 'billable', 'recurrence', 'position']));
                $new->project_id = $p->id;
                $new->creator_id = $actor->id;
                $new->number = $p->nextNumber('task_seq');
                $new->task_list_id = $listMap[$t->task_list_id] ?? null;
                $new->status_id = $open;
                $new->start_date = $mv($t->start_date);
                $new->due_date = $mv($t->due_date);
                $new->recurrence_until = $mv($t->recurrence_until);
                $new->save();
                $taskMap[$t->id] = $new->id;
                $new->tags()->sync($t->tags->pluck('id')->all());
                if ($keepAssignees) {
                    $ids = $t->assignees->pluck('id')->all();
                    $p->members()->syncWithoutDetaching(collect($ids)->mapWithKeys(fn ($i) => [$i => ['role' => 'member']])->all());
                    $new->assignees()->sync($ids);
                }
            }
            foreach ($tasks as $t) {
                if ($t->parent_id && isset($taskMap[$t->parent_id])) {
                    Task::where('id', $taskMap[$t->id])->update(['parent_id' => $taskMap[$t->parent_id]]);
                }
                foreach ($t->dependencies as $dep) {
                    if (isset($taskMap[$dep->id])) {
                        DB::table('task_dependencies')->insertOrIgnore(['task_id' => $taskMap[$t->id], 'depends_on_id' => $taskMap[$dep->id]]);
                    }
                }
            }

            foreach ($source->pages()->whereNull('parent_id')->get() as $pg) {
                $p->pages()->create(['title' => $pg->title, 'content' => $pg->content, 'user_id' => $actor->id]);
            }

            return $p;
        });
    }
}
