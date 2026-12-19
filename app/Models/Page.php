<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Page extends Model
{
    protected $guarded = [];

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function parent(): BelongsTo { return $this->belongsTo(Page::class, 'parent_id'); }
    public function children(): HasMany { return $this->hasMany(Page::class, 'parent_id')->orderBy('title'); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
