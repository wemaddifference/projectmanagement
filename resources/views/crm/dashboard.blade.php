@extends('layouts.app')
@section('title','CRM')
@section('content')
<div class="page-h"><h1>CRM</h1><div class="flex"><a class="btn" href="{{ route('crm.leads.index') }}?new=1"><x-icon name="plus"/> Lead</a><a class="btn primary" href="{{ route('crm.deals.index') }}?new=1"><x-icon name="plus"/> Deal</a></div></div>
@include('crm._nav')
<div class="grid g4 mb">
  <div class="card stat"><div class="l">Open leads</div><div class="n">{{ $stats['open_leads'] }}</div><div class="muted sm">{{ $stats['new_leads'] }} new this month</div></div>
  <div class="card stat"><div class="l">Open pipeline</div><div class="n">{{ number_format($stats['pipeline']) }}</div><div class="muted sm">{{ $stats['open_deals'] }} deals · forecast {{ number_format($stats['forecast']) }}</div></div>
  <div class="card stat"><div class="l">Won this month</div><div class="n">{{ number_format($stats['won_month']) }}</div><div class="muted sm">{{ $stats['won_month_count'] }} deals</div></div>
  <div class="card stat"><div class="l">Win rate</div><div class="n">{{ $stats['win_rate'] === null ? '—' : $stats['win_rate'].'%' }}</div></div>
</div>
<div class="grid g2 mb">
  <div class="card"><div class="hd"><h3>Pipeline by stage</h3></div><div class="bd">@php $max = max(1, $byStage->max('amount')); @endphp
    @foreach($byStage as $r)<div class="bar-row"><span class="lbl" style="width:130px">{{ $r['stage']->name }}</span><div class="bar prog"><i style="width:{{ $r['amount']/$max*100 }}%"></i></div><span class="val" style="width:90px">{{ number_format($r['amount']) }} <span class="muted sm">({{ $r['count'] }})</span></span></div>@endforeach</div></div>
  <div class="card"><div class="hd"><h3>Leads by status</h3></div><div class="bd">@php $lt = max(1, collect($leadStatus)->sum('count')); @endphp
    @foreach($leadStatus as $r)<div class="bar-row"><span class="lbl">{{ $r['label'] }}</span><div class="bar prog"><i style="width:{{ $r['count']/$lt*100 }}%"></i></div><span class="val">{{ $r['count'] }}</span></div>@endforeach
    @if($leadSource->count())<div class="muted sm" style="margin-top:12px">Top sources: {{ $leadSource->take(3)->map(fn($r)=>$r['label'].' ('.$r['count'].')')->join(', ') }}</div>@endif</div></div>
</div>
<div class="grid g2">
  <div class="card"><div class="hd"><h3>My activities</h3><a class="sm" href="{{ route('crm.activities.index') }}">All</a></div>
    @forelse($myActivities as $a)<div class="flex between" style="padding:9px 16px;border-bottom:1px solid var(--line)"><div><span class="badge">{{ \App\Models\Crm\Activity::TYPES[$a->type] }}</span> <b>{{ $a->subject }}</b><div class="muted sm">@if($a->related_url)<a href="{{ $a->related_url }}">{{ $a->related_label }}</a>@endif</div></div><span class="sm {{ $a->is_overdue ? 'due over' : 'muted' }}">{{ $a->due_at?->format('M j, H:i') }}</span></div>@empty<div class="empty">No open activities.</div>@endforelse</div>
  <div class="card"><div class="hd"><h3>Closing soon</h3></div>
    @forelse($closing as $d)<div class="flex between" style="padding:9px 16px;border-bottom:1px solid var(--line)"><div><a href="{{ route('crm.deals.show', $d) }}"><b>{{ $d->name }}</b></a><div class="muted sm">{{ $d->account?->name }} · {{ $d->stage?->name }}</div></div><div class="right"><b>{{ number_format($d->amount) }}</b><div class="sm {{ $d->is_overdue ? 'due over' : 'muted' }}">{{ $d->expected_close_date->format('M j') }}</div></div></div>@empty<div class="empty">No open deals.</div>@endforelse</div>
</div>
@endsection
