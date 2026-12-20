<?php

namespace App\Models\Crm;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Account extends Model
{
    use SoftDeletes;

    protected $table = 'crm_accounts';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['annual_revenue' => 'float'];
    }

    public function owner(): BelongsTo { return $this->belongsTo(User::class, 'owner_id'); }
    public function contacts(): HasMany { return $this->hasMany(Contact::class, 'account_id'); }
    public function deals(): HasMany { return $this->hasMany(Deal::class, 'account_id'); }
    public function activities(): MorphMany { return $this->morphMany(Activity::class, 'related')->latest(); }
}
