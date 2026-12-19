<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Attachment extends Model
{
    protected $guarded = [];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function attachable(): MorphTo { return $this->morphTo(); }

    public function getHumanSizeAttribute(): string
    {
        $b = $this->size;
        foreach (['B', 'KB', 'MB', 'GB'] as $u) {
            if ($b < 1024 || $u === 'GB') {
                return round($b, $u === 'B' ? 0 : 1).' '.$u;
            }
            $b /= 1024;
        }
    }
}
