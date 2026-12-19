<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Portal extends Model
{
    protected $guarded = [];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(ProjectGroup::class);
    }

    public function tags(): HasMany
    {
        return $this->hasMany(Tag::class);
    }
}
