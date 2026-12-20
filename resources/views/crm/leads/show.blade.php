@extends('layouts.app')
@section('title', $lead->full_name)
@section('content')
@php $badge = ['new'=>'info','contacted'=>'warn','qualified'=>'ok','unqualified'=>'bad','converted'=>'ok']; @endphp
<div class="page-h"><div><div class="muted sm"><a href="{{ route('crm.leads.index') }}">Leads</a></div><h1>{{ $lead->full_name }} <span class="badge {{ $badge[$lead->status] }}">{{ \App\Models\Crm\Lead::STATUSES[$lead->status] }}</span></h1><div class="muted">{{ $lead->job_title }}{{ $lead->job_title && $lead->company ? ' at ' : '' }}{{ $lead->company }}</div></div>
  <div class="flex wrap">@unless($lead->is_converted)<button class="btn" data-modal="lead-edit" data-fill="{{ json_encode(['first_name'=>$lead->first_name,'last_name'=>$lead->last_name,'company'=>$lead->company,'job_title'=>$lead->job_title,'email'=>$lead->email,'phone'=>$lead->phone,'status'=>$lead->status,'rating'=>$lead->rating,'source'=>$lead->source,'estimated_value'=>$lead->estimated_value,'owner_id'=>$lead->owner_id,'description'=>$lead->description]) }}">Edit</button>
    <button class="btn primary" data-modal="convert-modal">Convert</button>@endunless
    <form method="POST" action="{{ route('crm.leads.destroy', $lead) }}" data-confirm-submit="Delete this lead?">@csrf @method('DELETE')<button class="btn danger">Delete</button></form></div></div>
@include('crm._nav')
@if($lead->is_converted)<div class="flash ok">Converted {{ $lead->converted_at->format('M j, Y') }} →
  @if($lead->contact)<a href="{{ route('crm.contacts.show', $lead->contact) }}">{{ $lead->contact->full_name }}</a>@endif @if($lead->account) · <a href="{{ route('crm.accounts.show', $lead->account) }}">{{ $lead->account->name }}</a>@endif @if($lead->deal) · <a href="{{ route('crm.deals.show', $lead->deal) }}">{{ $lead->deal->name }}</a>@endif</div>@endif
<div class="grid g-main"><div>
  <div class="card"><div class="bd"><dl class="kv"><dt>Email</dt><dd>{{ $lead->email ?: '—' }}</dd><dt>Phone</dt><dd>{{ $lead->phone ?: '—' }}</dd><dt>Source</dt><dd>{{ \App\Models\Crm\Lead::SOURCES[$lead->source] ?? '—' }}</dd><dt>Rating</dt><dd>{{ $lead->rating ? ucfirst($lead->rating) : '—' }}</dd><dt>Est. value</dt><dd>{{ $lead->estimated_value ? number_format($lead->estimated_value, 2) : '—' }}</dd><dt>Owner</dt><dd>{{ $lead->owner?->name }}</dd><dt>Created</dt><dd>{{ $lead->created_at->format('M j, Y') }}</dd></dl>
    @if($lead->description)<div style="margin-top:12px;white-space:pre-wrap">{{ $lead->description }}</div>@endif</div></div>
  @include('crm._activities', ['record' => $lead, 'rel' => 'lead'])
</div></div>
@unless($lead->is_converted)
<x-modal id="lead-edit" title="Edit lead" :action="route('crm.leads.update', $lead)" method="PUT" wide>@include('crm.leads._form')</x-modal>
<x-modal id="convert-modal" title="Convert lead" :action="route('crm.leads.convert', $lead)" submit="Convert">
  <p class="muted">Creates a contact{{ $lead->company ? ' and account “'.$lead->company.'”' : '' }} and moves this lead's history to the contact.</p>
  <label style="display:flex;gap:6px;align-items:center;font-weight:500;margin-bottom:10px"><input type="checkbox" name="create_deal" value="1" checked> Also create a deal</label>
  <div class="f"><label>Deal name</label><input name="deal_name" value="{{ ($lead->company ?: $lead->full_name) }} deal"></div>
  <div class="row3"><div class="f"><label>Amount</label><input type="number" step="0.01" name="deal_amount" value="{{ $lead->estimated_value }}"></div><div class="f"><label>Stage</label><select name="stage_id">@foreach($stages as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div><div class="f"><label>Close date</label><input type="date" name="close_date"></div></div></x-modal>
@endunless
@endsection
