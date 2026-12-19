<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Folder extends Model
{
    protected $guarded = [];

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function parent(): BelongsTo { return $this->belongsTo(Folder::class, 'parent_id'); }
    public function children(): HasMany { return $this->hasMany(Folder::class, 'parent_id')->orderBy('name'); }
    public function documents(): HasMany { return $this->hasMany(Document::class); }

    public function breadcrumb(): array
    {
        $trail = [];
        for ($f = $this; $f; $f = $f->parent) {
            array_unshift($trail, $f);
        }

        return $trail;
    }
}
