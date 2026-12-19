<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Milestone extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'completed_at' => 'datetime'];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }
    public function taskLists(): HasMany { return $this->hasMany(TaskList::class); }
    public function bugs(): HasMany { return $this->hasMany(Bug::class); }

    public function getIsOverdueAttribute(): bool
    {
        return ! $this->completed_at && $this->end_date && $this->end_date->isPast() && ! $this->end_date->isToday();
    }

    public function getProgressAttribute(): int
    {
        $ids = $this->taskLists()->pluck('id');
        $total = Task::whereIn('task_list_id', $ids)->count();
        if (! $total) {
            return $this->completed_at ? 100 : 0;
        }
        $closed = Task::whereIn('task_list_id', $ids)->whereHas('status', fn ($q) => $q->where('is_closed', true))->count();

        return (int) round($closed / $total * 100);
    }
}
