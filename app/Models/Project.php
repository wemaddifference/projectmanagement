<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class Project extends Model
{
    use SoftDeletes;

    public const STATUSES = [
        'active' => 'Active',
        'on_hold' => 'On Hold',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
    ];

    public const DEFAULT_TASK_STATUSES = [
        ['name' => 'Open', 'color' => '#94a3b8', 'is_closed' => false],
        ['name' => 'In Progress', 'color' => '#3b82f6', 'is_closed' => false],
        ['name' => 'In Review', 'color' => '#f59e0b', 'is_closed' => false],
        ['name' => 'Closed', 'color' => '#22c55e', 'is_closed' => true],
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'start_date' => 'date', 'end_date' => 'date', 'is_template' => 'boolean',
            'is_archived' => 'boolean', 'budget' => 'float', 'hourly_rate' => 'float',
        ];
    }

    // ---- relations ----
    public function portal(): BelongsTo { return $this->belongsTo(Portal::class); }
    public function group(): BelongsTo { return $this->belongsTo(ProjectGroup::class, 'project_group_id'); }
    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }
    public function members(): BelongsToMany { return $this->belongsToMany(User::class)->withPivot('role')->orderBy('users.name'); }
    public function statuses(): HasMany { return $this->hasMany(TaskStatus::class)->orderBy('position'); }
    public function milestones(): HasMany { return $this->hasMany(Milestone::class)->orderBy('end_date'); }
    public function taskLists(): HasMany { return $this->hasMany(TaskList::class)->orderBy('position'); }
    public function tasks(): HasMany { return $this->hasMany(Task::class); }
    public function bugs(): HasMany { return $this->hasMany(Bug::class); }
    public function timeLogs(): HasMany { return $this->hasMany(TimeLog::class); }
    public function events(): HasMany { return $this->hasMany(Event::class); }
    public function folders(): HasMany { return $this->hasMany(Folder::class); }
    public function documents(): HasMany { return $this->hasMany(Document::class); }
    public function topics(): HasMany { return $this->hasMany(Topic::class); }
    public function pages(): HasMany { return $this->hasMany(Page::class); }
    public function invoices(): HasMany { return $this->hasMany(Invoice::class); }
    public function expenses(): HasMany { return $this->hasMany(Expense::class); }
    public function activities(): HasMany { return $this->hasMany(Activity::class); }

    // ---- access ----
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        $q->where('projects.portal_id', $user->portal_id);

        return $user->isAdmin()
            ? $q
            : $q->whereHas('members', fn ($m) => $m->where('users.id', $user->id));
    }

    public function roleFor(User $user): ?string
    {
        if ($user->portal_id !== $this->portal_id) {
            return null;
        }
        if ($user->isAdmin()) {
            return 'manager';
        }
        $member = $this->relationLoaded('members')
            ? $this->members->firstWhere('id', $user->id)
            : $this->members()->where('users.id', $user->id)->first();

        return $member?->pivot->role;
    }

    public function canView(User $user): bool { return $this->roleFor($user) !== null; }
    public function canManage(User $user): bool { return $this->roleFor($user) === 'manager'; }
    public function canContribute(User $user): bool { return in_array($this->roleFor($user), ['manager', 'member'], true); }

    // ---- helpers ----
    public function nextNumber(string $column): int
    {
        return DB::transaction(function () use ($column) {
            DB::table('projects')->where('id', $this->id)->increment($column);

            return (int) DB::table('projects')->where('id', $this->id)->value($column);
        });
    }

    public function createDefaultStatuses(): void
    {
        foreach (self::DEFAULT_TASK_STATUSES as $i => $s) {
            $this->statuses()->create($s + ['position' => $i]);
        }
    }

    public function openStatus(): ?TaskStatus
    {
        return $this->statuses()->where('is_closed', false)->first();
    }

    public function closedStatus(): ?TaskStatus
    {
        return $this->statuses()->where('is_closed', true)->first();
    }

    public function getProgressAttribute(): int
    {
        $total = $this->tasks()->count();
        if ($total === 0) {
            return 0;
        }
        $closed = $this->tasks()->whereHas('status', fn ($q) => $q->where('is_closed', true))->count();

        return (int) round($closed / $total * 100);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst($this->status);
    }
}
