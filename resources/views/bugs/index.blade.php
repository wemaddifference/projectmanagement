@extends('layouts.project')
@section('actions')@if($project->canContribute(auth()->user()))<button class="btn primary" data-modal="bug-modal"><x-icon name="plus"/> Report bug</button>@endif @endsection
@section('body')
<form class="flex wrap mb" method="GET"><input name="q" placeholder="Search bugs" value="{{ request('q') }}" style="width:200px">
  <select name="status" class="mini" data-autosubmit><option value="">Any status</option>@foreach(\App\Models\Bug::STATUSES as $k=>$l)<option value="{{ $k }}" @selected(request('status')===$k)>{{ $l }}</option>@endforeach</select>
  <select name="severity" class="mini" data-autosubmit><option value="">Any severity</option>@foreach(\App\Models\Bug::SEVERITIES as $k=>$l)<option value="{{ $k }}" @selected(request('severity')===$k)>{{ $l }}</option>@endforeach</select>
  <select name="assignee_id" class="mini" data-autosubmit><option value="">Anyone</option>@foreach($members as $m)<option value="{{ $m->id }}" @selected(request('assignee_id')==$m->id)>{{ $m->name }}</option>@endforeach</select>
  <label style="display:flex;gap:4px;align-items:center;margin:0"><input type="checkbox" name="open" value="1" @checked(request()->boolean('open')) data-autosubmit> Open only</label></form>
<div class="card flush"><table><thead><tr><th>Key</th><th>Title</th><th>Severity</th><th>Status</th><th>Assignee</th><th>Due</th></tr></thead><tbody>
@forelse($bugs as $b)<tr><td class="muted">{{ $b->key_label }}</td><td><a href="{{ route('projects.bugs.show', [$project, $b]) }}"><b>{{ $b->title }}</b></a>@if($b->module)<span class="muted sm"> · {{ $b->module }}</span>@endif</td>
  <td><span class="badge {{ in_array($b->severity,['show_stopper','critical']) ? 'bad' : ($b->severity==='major' ? 'warn' : '') }}">{{ \App\Models\Bug::SEVERITIES[$b->severity] }}</span></td>
  <td><span class="badge {{ $b->status==='closed' ? 'ok' : 'info' }}">{{ \App\Models\Bug::STATUSES[$b->status] }}</span></td><td>{{ $b->assignee?->name ?? '—' }}</td><td><x-partials.due :date="$b->due_date" :closed="!$b->is_open"/></td></tr>
@empty<tr><td colspan="6" class="empty">No bugs 🎉</td></tr>@endforelse</tbody></table></div>
@if($project->canContribute(auth()->user()))<x-modal id="bug-modal" title="Report bug" :action="route('projects.bugs.store', $project)" wide submit="Report">@include('bugs._form', ['bug' => null])</x-modal>@endif
@endsection
