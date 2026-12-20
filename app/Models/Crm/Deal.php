<?php

namespace App\Models\Crm;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Deal extends Model
{
    use SoftDeletes;

    protected $table = 'crm_deals';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['expected_close_date' => 'date', 'closed_at' => 'datetime', 'amount' => 'float'];
    }

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }
    public function account(): BelongsTo { return $this->belongsTo(Account::class, 'account_id'); }
    public function contact(): BelongsTo { return $this->belongsTo(Contact::class, 'contact_id'); }
    public function stage(): BelongsTo { return $this->belongsTo(Stage::class, 'stage_id'); }
    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function activities(): MorphMany { return $this->morphMany(Activity::class, 'related')->latest(); }

    public function getIsOpenAttribute(): bool
    {
        return $this->stage?->type === 'open';
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->is_open && $this->expected_close_date && $this->expected_close_date->isBefore(today());
    }

    public function getWeightedAmountAttribute(): float
    {
        return round($this->amount * ($this->stage?->probability ?? 0) / 100, 2);
    }

    /** Move to a stage and keep closed_at consistent. */
    public function moveTo(Stage $stage): void
    {
        $this->stage_id = $stage->id;
        $this->closed_at = $stage->type === 'open' ? null : ($this->closed_at ?? now());
        $this->save();
        $this->setRelation('stage', $stage);
    }
}
