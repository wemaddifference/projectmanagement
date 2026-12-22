@extends('layouts.app')
@section('title','Deals')
@section('content')
<div class="page-h"><h1>Deals</h1><div class="flex"><a class="btn" href="{{ route('crm.export','deals') }}"><x-icon name="download"/> CSV</a><button class="btn primary" data-modal="d-modal" id="new"><x-icon name="plus"/> New deal</button></div></div>
@include('crm._nav')
<div class="flex between wrap mb"><div class="chips"><a class="chip {{ $view==='board' ? 'on' : '' }}" href="{{ route('crm.deals.index', array_merge(request()->query(), ['view'=>'board'])) }}">Pipeline</a><a class="chip {{ $view==='list' ? 'on' : '' }}" href="{{ route('crm.deals.index', array_merge(request()->query(), ['view'=>'list'])) }}">List</a></div>
  <form class="flex" method="GET"><input type="hidden" name="view" value="{{ $view }}"><input name="q" placeholder="Search deals" value="{{ request('q') }}" style="width:180px"><select name="owner" class="mini" data-autosubmit><option value="">All owners</option><option value="me" @selected(request('owner')==='me')>Mine</option></select></form></div>
@if($view === 'board')
<div class="board">@foreach($lanes as $lane)
  <div class="lane" data-status="{{ $lane['stage']->id }}"><h3><span>{{ $lane['stage']->name }} <span class="muted sm">{{ $lane['stage']->probability }}%</span></span><span class="muted">{{ $lane['deals']->count() }}</span></h3><div class="muted sm" style="margin-bottom:8px">{{ number_format($lane['deals']->sum('amount')) }}</div>
    <div class="cards">@foreach($lane['deals'] as $d)
      <div class="kcard" draggable="true" data-id="{{ $d->id }}" data-move="{{ route('crm.deals.move', $d) }}"><a href="{{ route('crm.deals.show', $d) }}">{{ $d->name }}</a>
        <div class="muted sm" style="margin-top:4px">{{ $d->account?->name }}</div><div class="flex between" style="margin-top:8px"><b>{{ number_format($d->amount) }}</b><span class="sm {{ $d->is_overdue ? 'due over' : 'muted' }}">{{ $d->expected_close_date?->format('M j') }}</span></div><div style="margin-top:6px"><x-avatar :user="$d->owner"/></div>
        <select class="move-sel" data-move="{{ route('crm.deals.move', $d) }}" aria-label="Move to stage">@foreach($lanes as $ln)<option value="{{ $ln['stage']->id }}" @selected($ln['stage']->id === $d->stage_id)>{{ $ln['stage']->name }}</option>@endforeach</select></div>
    @endforeach</div></div>@endforeach</div>
@else
<div class="card flush"><table><thead><tr><th>Deal</th><th>Account</th><th>Stage</th><th class="right">Amount</th><th>Close</th><th>Owner</th></tr></thead><tbody>
@forelse($deals as $d)<tr><td><a href="{{ route('crm.deals.show', $d) }}"><b>{{ $d->name }}</b></a></td><td>{{ $d->account?->name }}</td><td><span class="badge {{ $d->stage?->type==='won' ? 'ok' : ($d->stage?->type==='lost' ? 'bad' : 'info') }}">{{ $d->stage?->name }}</span></td><td class="right"><b>{{ number_format($d->amount) }}</b></td><td><span class="{{ $d->is_overdue ? 'due over' : '' }}">{{ $d->expected_close_date?->format('M j, Y') }}</span></td><td>{{ $d->owner?->name }}</td></tr>
@empty<tr><td colspan="6" class="empty">No deals.</td></tr>@endforelse</tbody></table></div>
@endif
<x-modal id="d-modal" title="New deal" :action="route('crm.deals.store')" wide submit="Create deal">@include('crm.deals._form')</x-modal>
@push('scripts')<script>if(new URLSearchParams(location.search).get('new')){var b=document.getElementById('new');b&&b.click();}</script>@endpush
@endsection
