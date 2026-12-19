@extends('layouts.project')
@section('actions')<button class="btn primary" data-modal="log-modal"><x-icon name="plus"/> Log time</button>@endsection
@section('body')
<div class="flex between mb"><div class="chips"><a class="chip" href="{{ route('projects.timesheet', [$project, 'week'=>$weekStart->copy()->subWeek()->format('Y-m-d')]) }}">← Prev</a><span class="chip on">{{ $weekStart->format('M j') }} – {{ $weekEnd->format('M j, Y') }}</span><a class="chip" href="{{ route('projects.timesheet', [$project, 'week'=>$weekStart->copy()->addWeek()->format('Y-m-d')]) }}">Next →</a></div>
  <div class="flex"><span class="muted">Total <b>@hours($logs->sum('minutes'))</b></span>@if($manager)<a class="btn sm" href="{{ route('projects.reports.export', [$project,'timelogs']) }}"><x-icon name="download"/> CSV</a>@endif</div></div>
@if($manager)<div class="card flush mb"><table><thead><tr><th>Person</th>@foreach($days as $d)<th class="right">{{ $d->format('D j') }}</th>@endforeach<th class="right">Total</th></tr></thead><tbody>
  @forelse($matrix as $row)<tr><td>{{ $row['user']->name }}</td>@foreach($row['days'] as $m)<td class="right {{ $m ? '' : 'muted' }}">{{ $m ? \App\Models\TimeLog::format($m) : '–' }}</td>@endforeach<td class="right"><b>@hours($row['total'])</b></td></tr>@empty<tr><td colspan="9" class="empty">No time logged this week.</td></tr>@endforelse</tbody></table></div>@endif
<div class="card flush"><table><thead><tr><th>Date</th><th>Person</th><th>Item</th><th>Notes</th><th class="right">Time</th><th>Billable</th><th>Approval</th><th></th></tr></thead><tbody>
@forelse($logs as $l)<tr><td>{{ $l->log_date->format('M j') }}</td><td>{{ $l->user->name }}</td><td>{{ $l->loggable?->name ?? $l->loggable?->title ?? 'General' }}</td><td class="muted">{{ $l->notes }}</td><td class="right"><b>@hours($l->minutes)</b></td><td>{{ $l->billable ? 'Yes' : 'No' }}@if($l->invoice_id) <span class="badge">Invoiced</span>@endif</td>
  <td><span class="badge {{ $l->approval==='approved' ? 'ok' : ($l->approval==='rejected' ? 'bad' : 'warn') }}">{{ ucfirst($l->approval) }}</span>
    @if($manager && $l->approval==='pending')<form method="POST" action="{{ route('projects.time-logs.approval', [$project, $l]) }}" style="display:inline">@csrf<input type="hidden" name="approval" value="approved"><button class="btn sm">Approve</button></form>
    <form method="POST" action="{{ route('projects.time-logs.approval', [$project, $l]) }}" style="display:inline">@csrf<input type="hidden" name="approval" value="rejected"><button class="btn sm danger">Reject</button></form>@endif</td>
  <td class="right">@if(!$l->invoice_id && ($l->user_id === auth()->id() || $manager))<form method="POST" action="{{ route('projects.time-logs.destroy', [$project, $l]) }}" data-confirm-submit="Delete log?">@csrf @method('DELETE')<button class="btn ghost sm">✕</button></form>@endif</td></tr>
@empty<tr><td colspan="8" class="empty">No entries.</td></tr>@endforelse</tbody></table></div>
@include('timelogs._modal', ['projects' => collect()])
@endsection
