<?php

namespace App\Models\Crm;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contact extends Model
{
    use SoftDeletes;

    protected $table = 'crm_contacts';

    protected $guarded = [];

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }
    public function account(): BelongsTo { return $this->belongsTo(Account::class, 'account_id'); }
    public function deals(): HasMany { return $this->hasMany(Deal::class, 'contact_id'); }
    public function activities(): MorphMany { return $this->morphMany(Activity::class, 'related')->latest(); }

    public function getFullNameAttribute(): string
    {
        return trim(($this->first_name ?? '').' '.$this->last_name);
    }
}
