@extends('layouts.project')
@section('body')
<form method="POST" action="{{ route('projects.invoices.store', $project) }}">@csrf
<div class="card mb"><div class="hd"><h2>Invoice details</h2></div><div class="bd"><div class="row3"><div class="f"><label>Client name</label><input name="client_name"></div><div class="f"><label>Issue date</label><input type="date" name="issue_date" value="{{ today()->format('Y-m-d') }}" required></div><div class="f"><label>Due date</label><input type="date" name="due_date" value="{{ today()->addDays(30)->format('Y-m-d') }}"></div></div>
  <div class="row2"><div class="f"><label>Tax %</label><input type="number" step="0.01" name="tax_percent" value="0"></div><div class="f"><label>Notes</label><input name="notes"></div></div></div></div>
<div class="card mb"><div class="hd"><h2>Approved billable time</h2></div><table><tbody>@forelse($logs as $l)<tr><td><input type="checkbox" name="logs[]" value="{{ $l->id }}" checked></td><td>{{ $l->log_date->format('M j') }}</td><td>{{ $l->user->name }}</td><td class="muted">{{ $l->loggable?->name ?? $l->loggable?->title }} {{ $l->notes }}</td><td class="right">@hours($l->minutes)</td></tr>@empty<tr><td class="empty">No approved, uninvoiced billable time. Approve logs on the Time tab first.</td></tr>@endforelse</tbody></table></div>
<div class="card mb"><div class="hd"><h2>Billable expenses</h2></div><table><tbody>@forelse($expenses as $e)<tr><td><input type="checkbox" name="expenses[]" value="{{ $e->id }}" checked></td><td>{{ $e->expense_date->format('M j') }}</td><td>{{ $e->title }}</td><td class="right">{{ number_format($e->amount, 2) }}</td></tr>@empty<tr><td class="empty">None</td></tr>@endforelse</tbody></table></div>
<button class="btn primary">Create invoice</button></form>
@endsection
