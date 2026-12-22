<?php

namespace App\Http\Controllers\Api;

use App\Http\Api\Serializer;
use App\Http\Controllers\Crm\CrmController as Base;
use App\Models\Crm\Activity;
use App\Models\Crm\Deal;
use App\Models\Crm\Lead;
use Illuminate\Http\Request;

/** JSON endpoints for the CRM (staff only). Reuses the web CRM base class for scoping helpers. */
class CrmController extends Base
{
    public function summary()
    {
        $p = $this->portalId();
        $deals = Deal::with('stage')->where('portal_id', $p)->get();
        $open = $deals->filter(fn ($d) => $d->stage?->type === 'open');
        $won = $deals->filter(fn ($d) => $d->stage?->type === 'won' && $d->closed_at?->isSameMonth(now()));
        $leads = Lead::where('portal_id', $p)->get();

        return response()->json(['summary' => [
            'open_leads' => $leads->whereNotIn('status', ['converted', 'unqualified'])->count(), 'open_deals' => $open->count(),
            'pipeline' => (float) $open->sum('amount'), 'forecast' => round($open->sum(fn ($d) => $d->weighted_amount), 2),
            'won_month' => (float) $won->sum('amount'),
        ]]);
    }

    public function leads(Request $request)
    {
        $q = Lead::with('owner')->where('portal_id', $this->portalId());
        if ($request->query('status') === 'open') {
            $q->whereNotIn('status', ['converted', 'unqualified']);
        } elseif ($request->filled('status')) {
            $q->where('status', $request->query('status'));
        }
        if ($request->filled('q')) {
            $like = '%'.$request->query('q').'%';
            $q->where(fn ($w) => $w->where('first_name', 'like', $like)->orWhere('last_name', 'like', $like)->orWhere('company', 'like', $like));
        }

        return response()->json(['leads' => $q->latest()->limit(200)->get()->map(fn ($l) => Serializer::lead($l))->values()]);
    }

    public function showLead(Lead $lead)
    {
        $this->own($lead);
        $lead->load(['owner', 'activities.owner']);

        return response()->json(['lead' => Serializer::lead($lead) + ['activities' => $lead->activities->map(fn ($a) => $this->activity($a))->values()]]);
    }

    public function storeLead(Request $request)
    {
        $d = $request->validate([
            'first_name' => 'nullable|string|max:100', 'last_name' => 'required|string|max:100', 'company' => 'nullable|string|max:150', 'email' => 'nullable|email|max:150',
            'phone' => 'nullable|string|max:40', 'source' => 'nullable|in:'.implode(',', array_keys(Lead::SOURCES)), 'rating' => 'nullable|in:hot,warm,cold',
            'estimated_value' => 'nullable|numeric|min:0', 'description' => 'nullable|string|max:5000',
        ]);
        $lead = Lead::create($d + ['portal_id' => $this->portalId(), 'owner_id' => $this->me()->id, 'status' => 'new']);

        return response()->json(['lead' => Serializer::lead($lead->load('owner'))], 201);
    }

    public function deals()
    {
        $stages = $this->stages();
        $deals = Deal::with(['account', 'contact', 'owner', 'stage'])->where('portal_id', $this->portalId())->orderByDesc('amount')->get();

        return response()->json([
            'stages' => $stages->map(fn ($s) => Serializer::stage($s))->values(),
            'deals' => $deals->map(fn ($d) => Serializer::deal($d))->values(),
        ]);
    }

    public function showDeal(Deal $deal)
    {
        $this->own($deal);
        $deal->load(['account', 'contact', 'owner', 'stage', 'activities.owner']);

        return response()->json(['deal' => Serializer::deal($deal) + ['activities' => $deal->activities->map(fn ($a) => $this->activity($a))->values()]]);
    }

    public function moveDeal(Request $request, Deal $deal)
    {
        $this->own($deal);
        $d = $request->validate(['stage_id' => 'required|integer']);
        $stage = $this->stages()->firstWhere('id', $d['stage_id']);
        abort_unless($stage, 404);
        $deal->moveTo($stage);

        return response()->json(['deal' => Serializer::deal($deal->load(['account', 'contact', 'owner', 'stage']))]);
    }

    public function storeActivity(Request $request)
    {
        $d = $request->validate([
            'related' => 'required|in:lead,contact,account,deal', 'related_id' => 'required|integer', 'type' => 'required|in:'.implode(',', array_keys(Activity::TYPES)),
            'subject' => 'required|string|max:200', 'description' => 'nullable|string|max:5000', 'due_at' => 'nullable|date',
        ]);
        $class = Activity::RELATED[$d['related']];
        $target = $this->own($class::findOrFail($d['related_id']));
        $a = new Activity([
            'type' => $d['type'], 'subject' => $d['subject'], 'description' => $d['description'] ?? null, 'owner_id' => $this->me()->id,
            'due_at' => $d['type'] === 'note' ? null : ($d['due_at'] ?? null), 'completed_at' => $d['type'] === 'note' ? now() : null,
        ]);
        $a->portal_id = $this->portalId();
        $a->related()->associate($target);
        $a->save();

        return response()->json(['activity' => $this->activity($a->load('owner'))], 201);
    }

    public function toggleActivity(Activity $activity)
    {
        $this->own($activity);
        $activity->update(['completed_at' => $activity->completed_at ? null : now()]);

        return response()->json(['activity' => $this->activity($activity->load('owner'))]);
    }

    private function activity(Activity $a): array
    {
        return ['id' => $a->id, 'type' => $a->type, 'subject' => $a->subject, 'description' => $a->description, 'due_at' => $a->due_at?->toIso8601String(),
            'completed' => (bool) $a->completed_at, 'is_overdue' => $a->is_overdue, 'owner' => Serializer::person($a->owner)];
    }
}
