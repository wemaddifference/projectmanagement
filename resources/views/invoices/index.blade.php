@extends('layouts.project')
@section('actions')<a class="btn primary" href="{{ route('projects.invoices.create', $project) }}"><x-icon name="plus"/> New invoice</a>@endsection
@section('body')
<div class="card flush"><table><thead><tr><th>Number</th><th>Client</th><th>Issued</th><th>Due</th><th>Status</th><th class="right">Total</th></tr></thead><tbody>
@forelse($invoices as $i)<tr><td><a href="{{ route('projects.invoices.show', [$project, $i]) }}"><b>{{ $i->number }}</b></a></td><td>{{ $i->client_name }}</td><td>{{ $i->issue_date->format('M j, Y') }}</td><td>{{ $i->due_date?->format('M j, Y') }}</td><td><span class="badge {{ $i->status==='paid' ? 'ok' : ($i->status==='void' ? 'bad' : 'info') }}">{{ ucfirst($i->status) }}</span></td><td class="right"><b>{{ number_format($i->total, 2) }}</b></td></tr>
@empty<tr><td colspan="6" class="empty">No invoices yet.</td></tr>@endforelse</tbody></table></div>
@endsection
