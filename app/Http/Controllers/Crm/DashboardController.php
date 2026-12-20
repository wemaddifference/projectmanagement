<?php

namespace App\Http\Controllers\Crm;

use App\Models\Crm\Activity;
use App\Models\Crm\Deal;
use App\Models\Crm\Lead;

class DashboardController extends CrmController
{
    public function index()
    {
        $p = $this->portalId();
        $me = $this->me();
        $stages = $this->stages();
        $deals = Deal::with(['stage', 'account'])->where('portal_id', $p)->get();
        $open = $deals->filter(fn ($d) => $d->stage?->type === 'open');
        $won = $deals->filter(fn ($d) => $d->stage?->type === 'won');
        $lost = $deals->filter(fn ($d) => $d->stage?->type === 'lost');
        $wonMonth = $won->filter(fn ($d) => $d->closed_at && $d->closed_at->isSameMonth(now()));
        $closedCount = $won->count() + $lost->count();

        $byStage = $stages->where('type', 'open')->map(fn ($s) => [
            'stage' => $s, 'count' => $open->where('stage_id', $s->id)->count(), 'amount' => (float) $open->where('stage_id', $s->id)->sum('amount'),
        ])->values();

        $leads = Lead::where('portal_id', $p)->get();
        $leadStatus = collect(Lead::STATUSES)->map(fn ($l, $k) => ['label' => $l, 'count' => $leads->where('status', $k)->count()]);
        $leadSource = collect(Lead::SOURCES)->map(fn ($l, $k) => ['label' => $l, 'count' => $leads->where('source', $k)->count()])->filter(fn ($r) => $r['count'])->sortByDesc('count')->values();

        $myActivities = Activity::with('related')->where('portal_id', $p)->where('owner_id', $me->id)->whereNull('completed_at')
            ->where('type', '!=', 'note')->orderByRaw('due_at is null')->orderBy('due_at')->limit(8)->get();

        return view('crm.dashboard', [
            'stats' => [
                'open_leads' => $leads->whereNotIn('status', ['converted', 'unqualified'])->count(),
                'new_leads' => $leads->filter(fn ($l) => $l->created_at->isSameMonth(now()))->count(),
                'open_deals' => $open->count(), 'pipeline' => (float) $open->sum('amount'),
                'forecast' => round($open->sum(fn ($d) => $d->weighted_amount), 2),
                'won_month' => (float) $wonMonth->sum('amount'), 'won_month_count' => $wonMonth->count(),
                'win_rate' => $closedCount ? round($won->count() / $closedCount * 100) : null,
            ],
            'byStage' => $byStage, 'leadStatus' => $leadStatus, 'leadSource' => $leadSource, 'myActivities' => $myActivities,
            'closing' => $open->filter(fn ($d) => $d->expected_close_date)->sortBy('expected_close_date')->take(6),
        ]);
    }
}
