<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bug extends Model
{
    use SoftDeletes;

    public const SEVERITIES = ['show_stopper' => 'Show Stopper', 'critical' => 'Critical', 'major' => 'Major', 'minor' => 'Minor', 'trivial' => 'Trivial'];
    public const STATUSES = ['open' => 'Open', 'in_progress' => 'In Progress', 'to_be_tested' => 'To Be Tested', 'reopened' => 'Reopened', 'closed' => 'Closed'];
    public const CLASSIFICATIONS = ['security' => 'Security', 'crash' => 'Crash/Hang', 'data' => 'Data Loss', 'ui' => 'UI/Usability', 'performance' => 'Performance', 'feature' => 'Feature Request', 'other' => 'Other'];
    public const REPRODUCIBLE = ['always' => 'Always', 'sometimes' => 'Sometimes', 'rarely' => 'Rarely', 'unable' => 'Unable', 'not_tried' => 'Have not tried'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['due_date' => 'date', 'closed_at' => 'datetime'];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function milestone(): BelongsTo { return $this->belongsTo(Milestone::class); }
    public function reporter(): BelongsTo { return $this->belongsTo(User::class, 'reporter_id'); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assignee_id'); }
    public function comments(): MorphMany { return $this->morphMany(Comment::class, 'commentable')->oldest(); }
    public function attachments(): MorphMany { return $this->morphMany(Attachment::class, 'attachable')->latest(); }
    public function timeLogs(): MorphMany { return $this->morphMany(TimeLog::class, 'loggable'); }

    public function getKeyLabelAttribute(): string
    {
        return ($this->project?->key ?? 'B').'-B'.$this->number;
    }

    public function getIsOpenAttribute(): bool
    {
        return $this->status !== 'closed';
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->is_open && $this->due_date && $this->due_date->isBefore(today());
    }
}
