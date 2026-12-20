@extends('layouts.app')
@section('title','Contacts')
@section('content')
<div class="page-h"><h1>Contacts</h1><div class="flex"><a class="btn" href="{{ route('crm.export','contacts') }}"><x-icon name="download"/> CSV</a><button class="btn primary" data-modal="c-modal"><x-icon name="plus"/> New contact</button></div></div>
@include('crm._nav')
<form class="flex mb" method="GET"><input name="q" placeholder="Search contacts" value="{{ request('q') }}" style="width:220px"><select name="account" class="mini" data-autosubmit><option value="">All accounts</option>@foreach($accounts as $a)<option value="{{ $a->id }}" @selected(request('account')==$a->id)>{{ $a->name }}</option>@endforeach</select></form>
<div class="card flush"><table><thead><tr><th>Name</th><th>Account</th><th>Title</th><th>Email</th><th>Phone</th><th>Owner</th></tr></thead><tbody>
@forelse($contacts as $c)<tr><td><a href="{{ route('crm.contacts.show', $c) }}"><b>{{ $c->full_name }}</b></a></td><td>@if($c->account)<a href="{{ route('crm.accounts.show', $c->account) }}">{{ $c->account->name }}</a>@endif</td><td>{{ $c->job_title }}</td><td>{{ $c->email }}</td><td>{{ $c->phone ?: $c->mobile }}</td><td>{{ $c->owner?->name }}</td></tr>
@empty<tr><td colspan="6" class="empty">No contacts yet.</td></tr>@endforelse</tbody></table></div>
<x-modal id="c-modal" title="New contact" :action="route('crm.contacts.store')" wide submit="Create">@include('crm.contacts._form')</x-modal>
@endsection
