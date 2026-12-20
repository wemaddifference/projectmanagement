<?php

namespace App\Models\Crm;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Stage extends Model
{
    public $timestamps = false;

    protected $table = 'crm_stages';

    protected $guarded = [];

    public const DEFAULTS = [
        ['name' => 'Qualification', 'probability' => 10, 'type' => 'open'],
        ['name' => 'Needs Analysis', 'probability' => 25, 'type' => 'open'],
        ['name' => 'Proposal', 'probability' => 50, 'type' => 'open'],
        ['name' => 'Negotiation', 'probability' => 75, 'type' => 'open'],
        ['name' => 'Closed Won', 'probability' => 100, 'type' => 'won'],
        ['name' => 'Closed Lost', 'probability' => 0, 'type' => 'lost'],
    ];

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class, 'stage_id');
    }

    public static function ensureDefaults(int $portalId): void
    {
        if (static::where('portal_id', $portalId)->exists()) {
            return;
        }
        foreach (self::DEFAULTS as $i => $s) {
            static::create($s + ['portal_id' => $portalId, 'position' => $i]);
        }
    }

    public function getIsOpenAttribute(): bool
    {
        return $this->type === 'open';
    }
}
