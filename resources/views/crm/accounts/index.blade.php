@extends('layouts.app')
@section('title','Accounts')
@section('content')
<div class="page-h"><h1>Accounts</h1><div class="flex"><a class="btn" href="{{ route('crm.export','accounts') }}"><x-icon name="download"/> CSV</a><button class="btn primary" data-modal="a-modal"><x-icon name="plus"/> New account</button></div></div>
@include('crm._nav')
<form class="mb" method="GET"><input name="q" placeholder="Search accounts" value="{{ request('q') }}" style="width:240px"></form>
<div class="card flush"><table><thead><tr><th>Account</th><th>Industry</th><th>Location</th><th class="right">Contacts</th><th class="right">Deals</th><th>Owner</th></tr></thead><tbody>
@forelse($accounts as $a)<tr><td><x-icon name="building"/> <a href="{{ route('crm.accounts.show', $a) }}"><b>{{ $a->name }}</b></a></td><td>{{ $a->industry }}</td><td>{{ collect([$a->city,$a->country])->filter()->join(', ') }}</td><td class="right">{{ $a->contacts_count }}</td><td class="right">{{ $a->deals_count }}</td><td>{{ $a->owner?->name }}</td></tr>
@empty<tr><td colspan="6" class="empty">No accounts yet.</td></tr>@endforelse</tbody></table></div>
<x-modal id="a-modal" title="New account" :action="route('crm.accounts.store')" wide submit="Create">@include('crm.accounts._form')</x-modal>
@endsection
