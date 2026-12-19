<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Activity extends Model
{
    protected $guarded = [];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function subject(): MorphTo { return $this->morphTo(); }

    public static function record(Project $project, ?User $user, ?Model $subject, string $action, string $description, ?string $url = null): self
    {
        return static::create([
            'portal_id' => $project->portal_id,
            'project_id' => $project->id,
            'user_id' => $user?->id,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'action' => $action,
            'description' => $description,
            'url' => $url,
        ]);
    }
}
