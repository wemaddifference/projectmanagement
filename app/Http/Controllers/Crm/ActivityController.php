<?php

namespace App\Http\Controllers\Crm;

use App\Models\Crm\Activity;
use Illuminate\Http\Request;

class ActivityController extends CrmController
{
    public function index(Request $request)
    {
        $show = in_array($request->query('show'), ['mine', 'overdue', 'done', 'all'], true) ? $request->query('show') : 'mine';
        $q = Activity::with(['owner', 'related'])->where('portal_id', $this->portalId());
        match ($show) {
            'mine' => $q->where('owner_id', $this->me()->id)->whereNull('completed_at')->where('type', '!=', 'note'),
            'overdue' => $q->whereNull('completed_at')->where('type', '!=', 'note')->where('due_at', '<', now()),
            'done' => $q->whereNotNull('completed_at'),
            default => $q,
        };
        $activities = $q->orderByRaw('due_at is null')->orderBy('due_at')->limit(300)->get();

        return view('crm.activities.index', ['activities' => $activities, 'show' => $show]);
    }

    public function store(Request $request)
    {
        $d = $request->validate([
            'related' => 'required|string', 'related_id' => 'required|integer', 'type' => 'required|in:'.implode(',', array_keys(Activity::TYPES)),
            'subject' => 'required|string|max:200', 'description' => 'nullable|string|max:5000', 'due_at' => 'nullable|date', 'owner_id' => 'nullable|integer',
        ]);
        $class = Activity::RELATED[$d['related']] ?? abort(404);
        $target = $this->own($class::findOrFail($d['related_id']));
        $act = new Activity([
            'type' => $d['type'], 'subject' => $d['subject'], 'description' => $d['description'] ?? null,
            'due_at' => $d['type'] === 'note' ? null : ($d['due_at'] ?? null), 'owner_id' => $this->ownerId($d['owner_id'] ?? null),
            'completed_at' => $d['type'] === 'note' ? now() : null,
        ]);
        $act->portal_id = $this->portalId();
        $act->related()->associate($target);
        $act->save();

        return back()->with('success', $d['type'] === 'note' ? 'Note added.' : 'Activity scheduled.');
    }

    public function toggle(Activity $activity)
    {
        $this->own($activity);
        $activity->update(['completed_at' => $activity->completed_at ? null : now()]);

        return back();
    }

    public function destroy(Activity $activity)
    {
        $this->own($activity);
        abort_unless($this->canDelete($activity), 403);
        $activity->delete();

        return back()->with('success', 'Activity removed.');
    }
}
