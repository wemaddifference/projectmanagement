<?php

namespace App\Http\Controllers\Crm;

use App\Http\Controllers\Controller;
use App\Models\Crm\Stage;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

abstract class CrmController extends Controller
{
    protected function portalId(): int
    {
        return $this->me()->portal_id;
    }

    /** Records of other portals do not exist for this user. */
    protected function own(Model $m): Model
    {
        abort_unless($m->portal_id === $this->portalId(), 404);

        return $m;
    }

    protected function team()
    {
        return User::where('portal_id', $this->portalId())->where('active', true)->where('role', '!=', 'client')->orderBy('name')->get();
    }

    protected function stages()
    {
        Stage::ensureDefaults($this->portalId());

        return Stage::where('portal_id', $this->portalId())->orderBy('position')->get();
    }

    protected function ownerId(?int $id): int
    {
        return $this->team()->contains('id', $id) ? $id : $this->me()->id;
    }

    /** On edit, keep the current owner unless a valid new one is chosen. */
    protected function ownerFor(Model $m, ?int $id): ?int
    {
        return $id && $this->team()->contains('id', $id) ? $id : $m->owner_id;
    }

    protected function canDelete(Model $m): bool
    {
        return in_array($this->me()->role, ['admin', 'manager'], true) || $m->owner_id === $this->me()->id;
    }

    protected function requireDelete(Model $m): void
    {
        abort_unless($this->canDelete($m), 403, 'Only managers or the record owner can delete this.');
    }
}
