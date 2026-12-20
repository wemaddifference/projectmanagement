<?php

namespace App\Models\Crm;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use SoftDeletes;

    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'qualified' => 'Qualified', 'unqualified' => 'Unqualified', 'converted' => 'Converted'];
    public const RATINGS = ['hot' => 'Hot', 'warm' => 'Warm', 'cold' => 'Cold'];
    public const SOURCES = ['web' => 'Website', 'referral' => 'Referral', 'cold_call' => 'Cold call', 'email' => 'Email campaign', 'event' => 'Event', 'partner' => 'Partner', 'social' => 'Social media', 'other' => 'Other'];

    protected $table = 'crm_leads';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['converted_at' => 'datetime', 'estimated_value' => 'float'];
    }

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }
    public function contact(): BelongsTo { return $this->belongsTo(Contact::class, 'converted_contact_id'); }
    public function account(): BelongsTo { return $this->belongsTo(Account::class, 'converted_account_id'); }
    public function deal(): BelongsTo { return $this->belongsTo(Deal::class, 'converted_deal_id'); }
    public function activities(): MorphMany { return $this->morphMany(Activity::class, 'related')->latest(); }

    public function getFullNameAttribute(): string
    {
        return trim(($this->first_name ?? '').' '.$this->last_name);
    }

    public function getIsConvertedAttribute(): bool
    {
        return $this->status === 'converted';
    }
}
