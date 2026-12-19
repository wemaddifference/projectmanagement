<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Document extends Model
{
    protected $guarded = [];

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function folder(): BelongsTo { return $this->belongsTo(Folder::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function versions(): HasMany { return $this->hasMany(DocumentVersion::class)->orderByDesc('version'); }
    public function latestVersion(): HasOne { return $this->hasOne(DocumentVersion::class)->latestOfMany('version'); }
}
