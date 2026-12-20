@extends('layouts.app')
@section('title', $account->name)
@section('content')
<div class="page-h"><div><div class="muted sm"><a href="{{ route('crm.accounts.index') }}">Accounts</a></div><h1>{{ $account->name }}</h1><div class="muted">{{ $account->industry }}</div></div>
  <div class="flex"><button class="btn" data-modal="a-edit" data-fill="{{ json_encode(['name'=>$account->name,'industry'=>$account->industry,'website'=>$account->website,'phone'=>$account->phone,'email'=>$account->email,'city'=>$account->city,'country'=>$account->country,'employees'=>$account->employees,'annual_revenue'=>$account->annual_revenue,'owner_id'=>$account->owner_id,'description'=>$account->description]) }}">Edit</button>
    <form method="POST" action="{{ route('crm.accounts.destroy', $account) }}" data-confirm-submit="Delete this account? Contacts and deals stay but are unlinked.">@csrf @method('DELETE')<button class="btn danger">Delete</button></form></div></div>
@include('crm._nav')
<div class="grid g-main"><div>
  <div class="card"><div class="bd"><dl class="kv"><dt>Website</dt><dd>{{ $account->website ?: '—' }}</dd><dt>Phone</dt><dd>{{ $account->phone ?: '—' }}</dd><dt>Email</dt><dd>{{ $account->email ?: '—' }}</dd><dt>Location</dt><dd>{{ collect([$account->city,$account->country])->filter()->join(', ') ?: '—' }}</dd><dt>Employees</dt><dd>{{ $account->employees ?: '—' }}</dd><dt>Revenue</dt><dd>{{ $account->annual_revenue ? number_format($account->annual_revenue) : '—' }}</dd><dt>Owner</dt><dd>{{ $account->owner?->name }}</dd></dl>@if($account->description)<div style="margin-top:12px;white-space:pre-wrap">{{ $account->description }}</div>@endif</div></div>
  @include('crm._activities', ['record' => $account, 'rel' => 'account'])
</div><div>
  <div class="card mb"><div class="hd"><h3>Contacts ({{ $account->contacts->count() }})</h3></div>@forelse($account->contacts as $c)<div style="padding:9px 16px;border-bottom:1px solid var(--line)"><a href="{{ route('crm.contacts.show', $c) }}">{{ $c->full_name }}</a><div class="muted sm">{{ $c->job_title }} {{ $c->email }}</div></div>@empty<div class="empty">No contacts</div>@endforelse</div>
  <div class="card"><div class="hd"><h3>Deals ({{ $account->deals->count() }})</h3></div>@forelse($account->deals as $d)<div class="flex between" style="padding:9px 16px;border-bottom:1px solid var(--line)"><a href="{{ route('crm.deals.show', $d) }}">{{ $d->name }}</a><span class="muted sm">{{ $d->stage?->name }} · {{ number_format($d->amount) }}</span></div>@empty<div class="empty">No deals</div>@endforelse</div>
</div></div>
<x-modal id="a-edit" title="Edit account" :action="route('crm.accounts.update', $account)" method="PUT" wide>@include('crm.accounts._form')</x-modal>
@endsection
