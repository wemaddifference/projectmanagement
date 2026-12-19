@extends('layouts.project')
@section('actions')@unless(auth()->user()->isClient())<button class="btn" data-modal="ms-modal" data-action="{{ route('projects.milestones.store', $project) }}" data-method="POST" data-title="New milestone"><x-icon name="plus"/> Milestone</button>
<button class="btn primary" data-modal="tl-modal" data-action="{{ route('projects.task-lists.store', $project) }}" data-method="POST" data-title="New task list"><x-icon name="plus"/> Task list</button>@endunless @endsection
@section('body')
@forelse($milestones as $m)
<div class="card mb"><div class="hd"><div class="flex"><form method="POST" action="{{ route('projects.milestones.toggle', [$project, $m]) }}">@csrf<button class="chk {{ $m->completed_at ? 'on' : '' }}" title="Toggle"><x-icon name="check" style="width:12px;height:12px"/></button></form>
  <div><b>{{ $m->name }}</b> @if($m->flag==='external')<span class="badge info">External</span>@endif @if($m->is_overdue)<span class="badge bad">Overdue</span>@endif<div class="muted sm">{{ $m->start_date?->format('M j') }} → {{ $m->end_date?->format('M j, Y') }} · {{ $m->owner?->name }}</div></div></div>
  <div class="flex"><div style="width:120px" class="prog"><i style="width:{{ $m->progress }}%"></i></div><span class="sm muted">{{ $m->progress }}%</span>
  @unless(auth()->user()->isClient())<button class="btn sm" data-modal="ms-modal" data-action="{{ route('projects.milestones.update', [$project, $m]) }}" data-method="PUT" data-title="Edit milestone" data-delete="{{ route('projects.milestones.destroy', [$project, $m]) }}" data-fill="{{ json_encode(['name'=>$m->name,'description'=>$m->description,'start_date'=>$m->start_date?->format('Y-m-d'),'end_date'=>$m->end_date?->format('Y-m-d'),'flag'=>$m->flag,'owner_id'=>$m->owner_id]) }}">Edit</button>@endunless</div></div>
  <div class="bd">@forelse($m->taskLists as $l)<div><b>{{ $l->name }}</b> <span class="muted sm">{{ $l->tasks->count() }} tasks</span></div>@empty<span class="muted sm">No task lists linked.</span>@endforelse</div></div>
@empty<div class="card"><div class="empty">No milestones yet.</div></div>@endforelse
@unless(auth()->user()->isClient())
<x-modal id="ms-modal" title="Milestone" :action="route('projects.milestones.store', $project)" delete>
  <div class="f"><label>Name *</label><input name="name" required></div><div class="f"><label>Description</label><textarea name="description"></textarea></div>
  <div class="row2"><div class="f"><label>Start</label><input type="date" name="start_date"></div><div class="f"><label>End</label><input type="date" name="end_date"></div></div>
  <div class="row2"><div class="f"><label>Owner</label><select name="owner_id"><option value="">—</option>@foreach($members as $mm)<option value="{{ $mm->id }}">{{ $mm->name }}</option>@endforeach</select></div>
  <div class="f"><label>Visibility</label><select name="flag"><option value="internal">Internal</option><option value="external">External (clients see)</option></select></div></div></x-modal>
<x-modal id="tl-modal" title="Task list" :action="route('projects.task-lists.store', $project)">
  <div class="f"><label>Name *</label><input name="name" required></div><div class="row2"><div class="f"><label>Milestone</label><select name="milestone_id"><option value="">—</option>@foreach($milestones as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></div>
  <div class="f"><label>Visibility</label><select name="flag"><option value="internal">Internal</option><option value="external">External</option></select></div></div></x-modal>
@endunless
@endsection
