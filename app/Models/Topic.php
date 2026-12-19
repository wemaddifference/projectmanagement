<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Topic extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['pinned' => 'boolean', 'locked' => 'boolean'];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function comments(): MorphMany { return $this->morphMany(Comment::class, 'commentable')->oldest(); }
    public function attachments(): MorphMany { return $this->morphMany(Attachment::class, 'attachable')->latest(); }
}
