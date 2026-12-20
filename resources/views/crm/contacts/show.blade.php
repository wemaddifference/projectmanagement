@extends('layouts.app')
@section('title', $contact->full_name)
@section('content')
<div class="page-h"><div><div class="muted sm"><a href="{{ route('crm.contacts.index') }}">Contacts</a></div><h1>{{ $contact->full_name }}</h1><div class="muted">{{ $contact->job_title }}@if($contact->account) · <a href="{{ route('crm.accounts.show', $contact->account) }}">{{ $contact->account->name }}</a>@endif</div></div>
  <div class="flex"><button class="btn" data-modal="c-edit" data-fill="{{ json_encode(['first_name'=>$contact->first_name,'last_name'=>$contact->last_name,'account_id'=>$contact->account_id,'job_title'=>$contact->job_title,'email'=>$contact->email,'phone'=>$contact->phone,'mobile'=>$contact->mobile,'owner_id'=>$contact->owner_id,'description'=>$contact->description]) }}">Edit</button>
    <form method="POST" action="{{ route('crm.contacts.destroy', $contact) }}" data-confirm-submit="Delete this contact?">@csrf @method('DELETE')<button class="btn danger">Delete</button></form></div></div>
@include('crm._nav')
<div class="grid g-main"><div>
  <div class="card"><div class="bd"><dl class="kv"><dt>Email</dt><dd>{{ $contact->email ?: '—' }}</dd><dt>Phone</dt><dd>{{ $contact->phone ?: '—' }}</dd><dt>Mobile</dt><dd>{{ $contact->mobile ?: '—' }}</dd><dt>Owner</dt><dd>{{ $contact->owner?->name }}</dd></dl>@if($contact->description)<div style="margin-top:12px;white-space:pre-wrap">{{ $contact->description }}</div>@endif</div></div>
  @include('crm._activities', ['record' => $contact, 'rel' => 'contact'])
</div><div><div class="card"><div class="hd"><h3>Deals</h3></div>@forelse($contact->deals as $d)<div class="flex between" style="padding:9px 16px;border-bottom:1px solid var(--line)"><a href="{{ route('crm.deals.show', $d) }}">{{ $d->name }}</a><span class="muted sm">{{ $d->stage?->name }} · {{ number_format($d->amount) }}</span></div>@empty<div class="empty">No deals</div>@endforelse</div></div></div>
<x-modal id="c-edit" title="Edit contact" :action="route('crm.contacts.update', $contact)" method="PUT" wide>@include('crm.contacts._form')</x-modal>
@endsection
