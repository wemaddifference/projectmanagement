<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class TimeLog extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['log_date' => 'date', 'billable' => 'boolean'];
    }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function loggable(): MorphTo { return $this->morphTo(); }

    public function getHoursAttribute(): float
    {
        return round($this->minutes / 60, 2);
    }

    public static function format(int|float $minutes): string
    {
        $minutes = (int) round($minutes);

        return sprintf('%d:%02d', intdiv($minutes, 60), $minutes % 60);
    }

    /** Parse "1:30", "1.5", "90m", "2h 15m" into minutes. */
    public static function parseDuration(string $input): ?int
    {
        $s = strtolower(trim($input));
        if ($s === '') {
            return null;
        }
        if (preg_match('/^(\d+):(\d{1,2})$/', $s, $m)) {
            return (int) $m[1] * 60 + (int) $m[2];
        }
        if (preg_match('/^(?:(\d+(?:\.\d+)?)\s*h(?:ours?|rs?)?)?\s*(?:(\d+)\s*m(?:in(?:ute)?s?)?)?$/', $s, $m) && ($m[1] !== '' || ($m[2] ?? '') !== '')) {
            return (int) round(((float) ($m[1] ?: 0)) * 60 + (int) ($m[2] ?? 0));
        }
        if (is_numeric($s)) {
            return (int) round((float) $s * 60);
        }

        return null;
    }
}
