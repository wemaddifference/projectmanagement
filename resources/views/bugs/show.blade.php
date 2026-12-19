@extends('layouts.project')
@section('actions')@if($project->canContribute(auth()->user()))<button class="btn" data-modal="bug-edit">Edit</button>@endif
@if($project->canManage(auth()->user()))<form method="POST" action="{{ route('projects.bugs.destroy', [$project, $bug]) }}" data-confirm-submit="Delete bug?">@csrf @method('DELETE')<button class="btn danger">Delete</button></form>@endif @endsection
@section('body')
@php $can = $project->canContribute(auth()->user()); @endphp
<div class="grid g-main"><div>
  <div class="card"><div class="bd"><div class="muted sm">{{ $bug->key_label }}</div><h1>{{ $bug->title }}</h1><div style="white-space:pre-wrap;margin-top:12px">{{ $bug->description ?: 'No description.' }}</div></div></div>
  @include('partials.attachments', ['item' => $bug, 'type' => 'bug', 'canUpload' => $can])
  @include('partials.comments', ['item' => $bug, 'type' => 'bug', 'canComment' => $can])
</div><div><div class="card"><div class="bd"><dl class="kv">
  <dt>Status</dt><dd><span class="badge {{ $bug->status==='closed' ? 'ok' : 'info' }}">{{ \App\Models\Bug::STATUSES[$bug->status] }}</span></dd>
  <dt>Severity</dt><dd>{{ \App\Models\Bug::SEVERITIES[$bug->severity] }}</dd><dt>Class</dt><dd>{{ \App\Models\Bug::CLASSIFICATIONS[$bug->classification] ?? '—' }}</dd>
  <dt>Reproducible</dt><dd>{{ \App\Models\Bug::REPRODUCIBLE[$bug->reproducible] ?? '—' }}</dd><dt>Module</dt><dd>{{ $bug->module ?: '—' }}</dd>
  <dt>Assignee</dt><dd>{{ $bug->assignee?->name ?? 'Unassigned' }}</dd><dt>Reporter</dt><dd>{{ $bug->reporter?->name }}</dd>
  <dt>Milestone</dt><dd>{{ $bug->milestone?->name ?? '—' }}</dd><dt>Due</dt><dd><x-partials.due :date="$bug->due_date" :closed="!$bug->is_open"/></dd></dl></div></div>
  @if($can)<div class="card mt"><div class="hd"><h3>Log time</h3></div><div class="bd"><form method="POST" action="{{ route('projects.time-logs.store', $project) }}">@csrf<input type="hidden" name="loggable" value="bug:{{ $bug->id }}"><input type="hidden" name="billable" value="1">
    <div class="row2"><div class="f"><input type="date" name="log_date" value="{{ today()->format('Y-m-d') }}"></div><div class="f"><input name="duration" placeholder="1:30" required></div></div><button class="btn primary sm">Log time</button></form></div></div>@endif
</div></div>
@if($can)<x-modal id="bug-edit" title="Edit bug" :action="route('projects.bugs.update', [$project, $bug])" method="PUT" wide>@include('bugs._form')</x-modal>@endif
@endsection
