@extends('layouts.app')
@section('title','Timesheets')
@section('content')
<div class="page-h"><h1>My timesheet</h1><div class="flex">
  <button class="btn primary" data-modal="log-modal"><x-icon name="plus"/> Log time</button>
  <form method="POST" action="{{ route('timer.start') }}" class="flex">@csrf<select name="project_id" style="width:auto">@foreach($projects as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach</select><button class="btn"><x-icon name="play"/> Start timer</button></form></div></div>
<div class="flex between mb"><div class="chips"><a class="chip" href="{{ route('timesheets', ['week'=>$weekStart->copy()->subWeek()->format('Y-m-d')]) }}">← Prev</a><span class="chip on">{{ $weekStart->format('M j') }} – {{ $weekEnd->format('M j, Y') }}</span><a class="chip" href="{{ route('timesheets', ['week'=>$weekStart->copy()->addWeek()->format('Y-m-d')]) }}">Next →</a></div><span class="muted">Total <b>@hours($logs->sum('minutes'))</b></span></div>
<div class="grid g4 mb" style="grid-template-columns:repeat(7,1fr)">@foreach($days as $d)<div class="card stat" style="padding:10px"><div class="l">{{ $d->format('D j') }}</div><div class="n" style="font-size:18px">@hours($logs->filter(fn($l)=>$l->log_date->isSameDay($d))->sum('minutes'))</div></div>@endforeach</div>
<div class="card flush"><table><thead><tr><th>Date</th><th>Project</th><th>Item</th><th>Notes</th><th class="right">Time</th><th>Approval</th></tr></thead><tbody>
@forelse($logs as $l)<tr><td>{{ $l->log_date->format('D, M j') }}</td><td>{{ $l->project->name }}</td><td>{{ $l->loggable?->name ?? $l->loggable?->title ?? 'General' }}</td><td class="muted">{{ $l->notes }}</td><td class="right"><b>@hours($l->minutes)</b></td><td><span class="badge {{ $l->approval==='approved' ? 'ok' : ($l->approval==='rejected' ? 'bad' : 'warn') }}">{{ ucfirst($l->approval) }}</span></td></tr>
@empty<tr><td colspan="6" class="empty">No time logged this week.</td></tr>@endforelse</tbody></table></div>
@include('timelogs._modal', ['project' => null, 'tasks' => [], 'bugs' => []])
@push('scripts')<script>document.addEventListener('submit',function(e){var s=document.getElementById('log-project');if(s&&e.target.closest('#log-modal')){e.target.action=s.options[s.selectedIndex].dataset.url;}});</script>@endpush
@endsection
