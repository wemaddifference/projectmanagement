@extends('layouts.app')
@section('title', $deal->name)
@section('content')
<div class="page-h"><div><div class="muted sm"><a href="{{ route('crm.deals.index') }}">Deals</a></div><h1>{{ $deal->name }}</h1><div class="muted">{{ number_format($deal->amount, 2) }} · @if($deal->account)<a href="{{ route('crm.accounts.show', $deal->account) }}">{{ $deal->account->name }}</a>@endif @if($deal->contact) · <a href="{{ route('crm.contacts.show', $deal->contact) }}">{{ $deal->contact->full_name }}</a>@endif</div></div>
  <div class="flex wrap">
    @if($deal->project)<a class="btn" href="{{ route('projects.show', $deal->project) }}"><x-icon name="folder"/> Open project</a>
    @elseif($deal->stage?->type === 'won' && auth()->user()->canCreateProjects())<form method="POST" action="{{ route('crm.deals.project', $deal) }}">@csrf<button class="btn primary"><x-icon name="folder"/> Create project</button></form>@endif
    <button class="btn" data-modal="d-edit" data-fill="{{ json_encode(['name'=>$deal->name,'amount'=>$deal->amount,'stage_id'=>$deal->stage_id,'expected_close_date'=>$deal->expected_close_date?->format('Y-m-d'),'account_id'=>$deal->account_id,'contact_id'=>$deal->contact_id,'owner_id'=>$deal->owner_id,'lost_reason'=>$deal->lost_reason,'description'=>$deal->description]) }}">Edit</button>
    <form method="POST" action="{{ route('crm.deals.destroy', $deal) }}" data-confirm-submit="Delete this deal?">@csrf @method('DELETE')<button class="btn danger">Delete</button></form></div></div>
@include('crm._nav')
<div class="card mb"><div class="bd flex wrap" style="gap:6px">@foreach($stages as $s)@php $cur = $s->id === $deal->stage_id; @endphp<span class="badge {{ $cur ? ($s->type==='won' ? 'ok' : ($s->type==='lost' ? 'bad' : 'info')) : '' }}" style="padding:6px 14px;{{ $cur ? '' : 'opacity:.6' }}">{{ $s->name }}</span>@endforeach</div></div>
<div class="grid g-main"><div>
  <div class="card"><div class="bd"><dl class="kv"><dt>Stage</dt><dd>{{ $deal->stage?->name }} ({{ $deal->stage?->probability }}%)</dd><dt>Weighted</dt><dd>{{ number_format($deal->weighted_amount, 2) }}</dd><dt>Expected close</dt><dd><span class="{{ $deal->is_overdue ? 'due over' : '' }}">{{ $deal->expected_close_date?->format('M j, Y') ?? '—' }}</span></dd><dt>Owner</dt><dd>{{ $deal->owner?->name }}</dd>@if($deal->closed_at)<dt>Closed</dt><dd>{{ $deal->closed_at->format('M j, Y') }}</dd>@endif @if($deal->lost_reason)<dt>Lost reason</dt><dd>{{ $deal->lost_reason }}</dd>@endif</dl>@if($deal->description)<div style="margin-top:12px;white-space:pre-wrap">{{ $deal->description }}</div>@endif</div></div>
  @include('crm._activities', ['record' => $deal, 'rel' => 'deal'])
</div></div>
<x-modal id="d-edit" title="Edit deal" :action="route('crm.deals.update', $deal)" method="PUT" wide>@include('crm.deals._form')</x-modal>
@endsection
