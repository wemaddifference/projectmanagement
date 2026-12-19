@extends('layouts.project')
@section('actions')@if($canContribute && !auth()->user()->isClient())
  <form method="POST" action="{{ route('projects.tasks.duplicate', [$project, $task]) }}">@csrf<button class="btn"><x-icon name="copy"/> Duplicate</button></form>
  <button class="btn" data-modal="edit-task">Edit</button>
  <form method="POST" action="{{ route('projects.tasks.destroy', [$project, $task]) }}" data-confirm-submit="Delete this task?">@csrf @method('DELETE')<button class="btn danger">Delete</button></form>@endif @endsection
@section('body')
@php $staff = $canContribute && !auth()->user()->isClient(); @endphp
<div class="grid g-main">
<div>
  <div class="card"><div class="bd">
    <div class="flex" style="align-items:flex-start">
      @if($staff)<form id="toggle-form" method="POST" action="{{ route('projects.tasks.toggle', [$project, $task]) }}">@csrf</form>
        <button form="toggle-form" class="chk {{ $task->is_closed ? 'on' : '' }}" style="margin-top:4px"><x-icon name="check" style="width:11px;height:11px"/></button>@endif
      <div class="grow"><div class="muted sm">{{ $task->key_label }}@if($task->parent) · subtask of <a href="{{ route('projects.tasks.show', [$project, $task->parent]) }}">{{ $task->parent->name }}</a>@endif</div>
        <h1 style="{{ $task->is_closed ? 'text-decoration:line-through;color:var(--mute)' : '' }}">{{ $task->name }}</h1></div></div>
    <div style="white-space:pre-wrap;margin-top:14px">{{ $task->description ?: '' }}@unless($task->description)<span class="muted">No description.</span>@endunless</div>
  </div></div>

  <div class="card mt"><div class="hd"><h3>Subtasks ({{ $task->subtasks->count() }})</h3></div><div class="bd">
    @foreach($task->subtasks as $st)<div class="flex" style="margin-bottom:6px"><span class="chk {{ $st->is_closed ? 'on' : '' }}"></span><a href="{{ route('projects.tasks.show', [$project, $st]) }}" style="{{ $st->is_closed ? 'text-decoration:line-through;color:var(--mute)' : '' }}">{{ $st->name }}</a><span class="grow"></span>@include('partials.avatars', ['users' => $st->assignees])</div>@endforeach
    @if($staff && !$task->parent_id)<form method="POST" action="{{ route('projects.tasks.store', $project) }}" class="flex mt">@csrf<input type="hidden" name="parent_id" value="{{ $task->id }}"><input type="hidden" name="task_list_id" value="{{ $task->task_list_id }}"><input name="name" placeholder="Add a subtask…" required><button class="btn">Add</button></form>@endif</div></div>

  <div class="card mt"><div class="hd"><h3>Dependencies</h3></div><div class="bd">
    <div class="muted sm">Blocked by</div>
    @forelse($task->dependencies as $d)<div class="flex" style="margin:4px 0"><span class="badge {{ $d->is_closed ? 'ok' : 'warn' }}">{{ $d->is_closed ? 'Done' : 'Open' }}</span><a href="{{ route('projects.tasks.show', [$project, $d]) }}">{{ $d->key_label }} {{ $d->name }}</a>
      @if($staff)<form method="POST" action="{{ route('projects.tasks.dependencies.destroy', [$project, $task, $d->id]) }}">@csrf @method('DELETE')<button class="btn ghost sm">✕</button></form>@endif</div>@empty<div class="muted">None</div>@endforelse
    @if($task->dependents->count())<div class="muted sm mt">Blocks</div>@foreach($task->dependents as $d)<div style="margin:4px 0"><a href="{{ route('projects.tasks.show', [$project, $d]) }}">{{ $d->key_label }} {{ $d->name }}</a></div>@endforeach @endif
    @if($staff)<form method="POST" action="{{ route('projects.tasks.dependencies.store', [$project, $task]) }}" class="flex mt">@csrf<select name="depends_on_id" required><option value="">Add dependency…</option>@foreach($candidates as $c)<option value="{{ $c->id }}">{{ $project->key }}-{{ $c->number }} {{ $c->name }}</option>@endforeach</select><button class="btn">Add</button></form>@endif</div></div>

  @include('partials.attachments', ['item' => $task, 'type' => 'task', 'canUpload' => $staff])
  @include('partials.comments', ['item' => $task, 'type' => 'task', 'canComment' => $canContribute])
</div>
<div>
  <div class="card"><div class="bd"><dl class="kv">
    <dt>Status</dt><dd><span class="badge" style="background:{{ $task->status?->color }}22;color:{{ $task->status?->color }}">{{ $task->status?->name }}</span></dd>
    <dt>Priority</dt><dd>@include('partials.prio', ['p' => $task->priority])</dd>
    <dt>Owners</dt><dd>@forelse($task->assignees as $a)<div class="flex" style="margin-bottom:4px"><x-avatar :user="$a"/>{{ $a->name }}</div>@empty<span class="muted">Unassigned</span>@endforelse</dd>
    <dt>List</dt><dd>{{ $task->list?->name ?? '—' }}@if($task->list?->milestone) <span class="muted sm">({{ $task->list->milestone->name }})</span>@endif</dd>
    <dt>Start</dt><dd>{{ $task->start_date?->format('M j, Y') ?? '—' }}</dd>
    <dt>Due</dt><dd><x-partials.due :date="$task->due_date" :closed="$task->is_closed"/></dd>
    <dt>Estimate</dt><dd>{{ $task->estimated_hours }}h</dd>
    @unless(auth()->user()->isClient())<dt>Logged</dt><dd>@hours($task->logged_minutes) <span class="muted sm">{{ $task->billable ? 'billable' : 'non-billable' }}</span></dd>@endunless
    <dt>Tags</dt><dd>@forelse($task->tags as $tg)<span class="badge info">{{ $tg->name }}</span> @empty — @endforelse</dd>
    @if($task->recurrence)<dt>Repeats</dt><dd>{{ ucfirst($task->recurrence) }}@if($task->recurrence_until) until {{ $task->recurrence_until->format('M j, Y') }}@endif</dd>@endif
    <dt>Created</dt><dd>{{ $task->created_at->format('M j, Y') }} by {{ $task->creator?->name }}</dd>
  </dl></div></div>
  @unless(auth()->user()->isClient())
  <div class="card mt"><div class="hd"><h3>Time</h3></div><div class="bd">
    @if($staff)
    <form method="POST" action="{{ route('timer.start') }}" class="mb">@csrf<input type="hidden" name="project_id" value="{{ $project->id }}"><input type="hidden" name="loggable" value="task:{{ $task->id }}"><button class="btn"><x-icon name="play"/> Start timer</button></form>
    <form method="POST" action="{{ route('projects.time-logs.store', $project) }}">@csrf<input type="hidden" name="loggable" value="task:{{ $task->id }}"><input type="hidden" name="billable" value="{{ $task->billable ? 1 : 0 }}">
      <div class="row2"><div class="f"><label>Date</label><input type="date" name="log_date" value="{{ today()->format('Y-m-d') }}"></div><div class="f"><label>Time (1:30, 1.5, 90m)</label><input name="duration" required></div></div>
      <div class="f"><input name="notes" placeholder="Notes"></div><button class="btn primary sm">Log time</button></form>@endif
    @foreach($task->timeLogs->sortByDesc('log_date') as $l)<div class="flex between sm" style="margin-top:8px"><span>{{ $l->user->name }} · {{ $l->log_date->format('M j') }}</span><b>@hours($l->minutes)</b></div>@endforeach</div></div>
  @endunless
  <div class="card mt"><div class="hd"><h3>Activity</h3></div><div class="bd sm">@forelse($activities as $a)<div style="margin-bottom:6px"><b>{{ $a->user?->name }}</b> {{ $a->description }} <span class="muted">· {{ $a->created_at->diffForHumans() }}</span></div>@empty<span class="muted">No activity</span>@endforelse</div></div>
</div></div>
@if($staff)
<x-modal id="edit-task" title="Edit task" :action="route('projects.tasks.update', [$project, $task])" method="PUT" wide>
  @include('tasks._form')
</x-modal>
@endif
@endsection
