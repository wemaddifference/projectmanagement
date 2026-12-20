<?php

namespace App\Models\Crm;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Activity extends Model
{
    public const TYPES = ['task' => 'Task', 'call' => 'Call', 'meeting' => 'Meeting', 'email' => 'Email', 'note' => 'Note'];

    /** Short keys used in forms/URLs → model classes. */
    public const RELATED = ['lead' => Lead::class, 'contact' => Contact::class, 'account' => Account::class, 'deal' => Deal::class];

    protected $table = 'crm_activities';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }
    public function related(): MorphTo { return $this->morphTo(); }

    public function getIsOverdueAttribute(): bool
    {
        return $this->type !== 'note' && ! $this->completed_at && $this->due_at && $this->due_at->isPast();
    }

    public function getRelatedLabelAttribute(): string
    {
        $r = $this->related;

        return match (true) {
            $r instanceof Lead, $r instanceof Contact => $r->full_name,
            $r instanceof Account, $r instanceof Deal => $r->name,
            default => '—',
        };
    }

    public function getRelatedUrlAttribute(): ?string
    {
        $r = $this->related;

        return match (true) {
            $r instanceof Lead => route('crm.leads.show', $r),
            $r instanceof Contact => route('crm.contacts.show', $r),
            $r instanceof Account => route('crm.accounts.show', $r),
            $r instanceof Deal => route('crm.deals.show', $r),
            default => null,
        };
    }
}
