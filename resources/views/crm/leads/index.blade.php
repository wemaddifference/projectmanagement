@extends('layouts.app')
@section('title','Leads')
@section('content')
@php $badge = ['new'=>'info','contacted'=>'warn','qualified'=>'ok','unqualified'=>'bad','converted'=>'ok']; $rate = ['hot'=>'bad','warm'=>'warn','cold'=>'info']; @endphp
<div class="page-h"><h1>Leads</h1><div class="flex wrap"><a class="btn" href="{{ route('crm.export','leads') }}"><x-icon name="download"/> CSV</a><button class="btn" data-modal="imp-modal">Import CSV</button><button class="btn primary" data-modal="lead-modal" id="new"><x-icon name="plus"/> New lead</button></div></div>
@include('crm._nav')
<form class="flex wrap mb" method="GET"><input name="q" placeholder="Search leads" value="{{ request('q') }}" style="width:200px">
  <select name="status" class="mini" data-autosubmit><option value="">All statuses</option><option value="open" @selected(request('status')==='open')>Open (not converted)</option>@foreach(\App\Models\Crm\Lead::STATUSES as $k=>$l)<option value="{{ $k }}" @selected(request('status')===$k)>{{ $l }}</option>@endforeach</select>
  <select name="rating" class="mini" data-autosubmit><option value="">Any rating</option>@foreach(\App\Models\Crm\Lead::RATINGS as $k=>$l)<option value="{{ $k }}" @selected(request('rating')===$k)>{{ $l }}</option>@endforeach</select>
  <select name="source" class="mini" data-autosubmit><option value="">Any source</option>@foreach(\App\Models\Crm\Lead::SOURCES as $k=>$l)<option value="{{ $k }}" @selected(request('source')===$k)>{{ $l }}</option>@endforeach</select>
  <select name="owner" class="mini" data-autosubmit><option value="">Any owner</option><option value="me" @selected(request('owner')==='me')>Me</option>@foreach($team as $t)<option value="{{ $t->id }}" @selected(request('owner')==$t->id)>{{ $t->name }}</option>@endforeach</select></form>
<div class="card flush"><table><thead><tr><th>Name</th><th>Company</th><th>Email</th><th>Status</th><th>Rating</th><th>Source</th><th class="right">Est. value</th><th>Owner</th></tr></thead><tbody>
@forelse($leads as $l)<tr><td><a href="{{ route('crm.leads.show', $l) }}"><b>{{ $l->full_name }}</b></a></td><td>{{ $l->company }}</td><td>{{ $l->email }}</td><td><span class="badge {{ $badge[$l->status] ?? '' }}">{{ \App\Models\Crm\Lead::STATUSES[$l->status] }}</span></td><td>@if($l->rating)<span class="badge {{ $rate[$l->rating] }}">{{ ucfirst($l->rating) }}</span>@endif</td><td>{{ \App\Models\Crm\Lead::SOURCES[$l->source] ?? '' }}</td><td class="right">{{ $l->estimated_value ? number_format($l->estimated_value) : '' }}</td><td>{{ $l->owner?->name }}</td></tr>
@empty<tr><td colspan="8" class="empty">No leads found.</td></tr>@endforelse</tbody></table></div>
<x-modal id="lead-modal" title="New lead" :action="route('crm.leads.store')" wide submit="Create lead">@include('crm.leads._form')</x-modal>
<x-modal id="imp-modal" title="Import leads from CSV" :action="route('crm.leads.import')" files submit="Import"><p class="muted">Header row required. Columns: <code>first_name, last_name, company, email, phone, job_title, source</code> (<code>last_name</code> is mandatory). Up to 1000 rows.</p><div class="f"><input type="file" name="file" accept=".csv,text/csv" required></div></x-modal>
@push('scripts')<script>if(new URLSearchParams(location.search).get('new')){var b=document.getElementById('new');b&&b.click();}</script>@endpush
@endsection
