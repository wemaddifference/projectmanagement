<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use SoftDeletes;

    public const PRIORITIES = ['none' => 'None', 'low' => 'Low', 'medium' => 'Medium', 'high' => 'High'];
    public const RECURRENCES = ['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'start_date' => 'date', 'due_date' => 'date', 'recurrence_until' => 'date',
            'completed_at' => 'datetime', 'billable' => 'boolean', 'estimated_hours' => 'float',
        ];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function list(): BelongsTo { return $this->belongsTo(TaskList::class, 'task_list_id'); }
    public function parent(): BelongsTo { return $this->belongsTo(Task::class, 'parent_id'); }
    public function subtasks(): HasMany { return $this->hasMany(Task::class, 'parent_id')->orderBy('position')->orderBy('id'); }
    public function status(): BelongsTo { return $this->belongsTo(TaskStatus::class, 'status_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'creator_id'); }
    public function assignees(): BelongsToMany { return $this->belongsToMany(User::class); }
    public function dependencies(): BelongsToMany { return $this->belongsToMany(Task::class, 'task_dependencies', 'task_id', 'depends_on_id'); }
    public function dependents(): BelongsToMany { return $this->belongsToMany(Task::class, 'task_dependencies', 'depends_on_id', 'task_id'); }
    public function tags(): MorphToMany { return $this->morphToMany(Tag::class, 'taggable'); }
    public function comments(): MorphMany { return $this->morphMany(Comment::class, 'commentable')->oldest(); }
    public function attachments(): MorphMany { return $this->morphMany(Attachment::class, 'attachable')->latest(); }
    public function timeLogs(): MorphMany { return $this->morphMany(TimeLog::class, 'loggable'); }

    public function getKeyLabelAttribute(): string
    {
        return ($this->project?->key ?? 'T').'-'.$this->number;
    }

    public function getIsClosedAttribute(): bool
    {
        return (bool) $this->status?->is_closed;
    }

    public function getIsOverdueAttribute(): bool
    {
        return ! $this->is_closed && $this->due_date && $this->due_date->isBefore(today());
    }

    public function getLoggedMinutesAttribute(): int
    {
        return (int) $this->timeLogs()->sum('minutes');
    }

    public function isBlocked(): bool
    {
        return $this->dependencies()->whereHas('status', fn ($q) => $q->where('is_closed', false))->exists();
    }

    /** Apply a status and keep completion fields consistent. */
    public function applyStatus(TaskStatus $status): void
    {
        $this->status_id = $status->id;
        if ($status->is_closed) {
            $this->completed_at ??= now();
            $this->percent_complete = 100;
        } else {
            $this->completed_at = null;
            if ($this->percent_complete === 100) {
                $this->percent_complete = 0;
            }
        }
    }

    /** True if $candidate is reachable by following dependencies from this task (cycle detection). */
    public function dependsOnTransitively(int $candidateId, array $seen = []): bool
    {
        foreach ($this->dependencies()->pluck('tasks.id') as $id) {
            if ($id === $candidateId) {
                return true;
            }
            if (in_array($id, $seen, true)) {
                continue;
            }
            $seen[] = $id;
            $next = Task::find($id);
            if ($next && $next->dependsOnTransitively($candidateId, $seen)) {
                return true;
            }
        }

        return false;
    }
}
