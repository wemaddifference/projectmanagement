@extends('layouts.project')
@section('body')
<div class="grid g-main">
<form method="POST" action="{{ route('projects.update', $project) }}" class="card">@csrf @method('PUT')<div class="hd"><h2>Project settings</h2></div><div class="bd">
  <div class="f"><label>Name</label><input name="name" value="{{ old('name', $project->name) }}" required></div>
  <div class="f"><label>Description</label><textarea name="description">{{ old('description', $project->description) }}</textarea></div>
  <div class="row3"><div class="f"><label>Status</label><select name="status">@foreach(\App\Models\Project::STATUSES as $k=>$l)<option value="{{ $k }}" @selected($project->status===$k)>{{ $l }}</option>@endforeach</select></div>
    <div class="f"><label>Group</label><select name="project_group_id"><option value="">—</option>@foreach($groups as $g)<option value="{{ $g->id }}" @selected($project->project_group_id===$g->id)>{{ $g->name }}</option>@endforeach</select></div>
    <div class="f"><label>Color</label><input type="color" name="color" value="{{ $project->color }}"></div></div>
  <div class="row2"><div class="f"><label>Start</label><input type="date" name="start_date" value="{{ $project->start_date?->format('Y-m-d') }}"></div><div class="f"><label>End</label><input type="date" name="end_date" value="{{ $project->end_date?->format('Y-m-d') }}"></div></div>
  <div class="row2"><div class="f"><label>Budget</label><input type="number" step="0.01" name="budget" value="{{ $project->budget }}"></div><div class="f"><label>Hourly rate</label><input type="number" step="0.01" name="hourly_rate" value="{{ $project->hourly_rate }}"></div></div>
  <button class="btn primary">Save</button></div></form>
<div>
  <div class="card mb"><div class="hd"><h2>Task statuses</h2></div><div class="bd" data-sortable="{{ route('projects.statuses.reorder', $project) }}">
    @foreach($project->statuses as $s)
    <form method="POST" action="{{ route('projects.statuses.update', [$project, $s]) }}" class="flex" data-id="{{ $s->id }}" style="margin-bottom:8px;cursor:grab">@csrf @method('PUT')
      <span class="muted">⋮⋮</span><input type="color" name="color" value="{{ $s->color }}"><input name="name" value="{{ $s->name }}" required>
      <label style="display:flex;gap:4px;align-items:center;white-space:nowrap;margin:0"><input type="checkbox" name="is_closed" value="1" @checked($s->is_closed)> Closed</label><button class="btn sm">Save</button>
      <button class="btn danger sm" formaction="{{ route('projects.statuses.destroy', [$project, $s]) }}" formmethod="POST" name="_method" value="DELETE" data-confirm="Remove status?">✕</button></form>
    @endforeach</div>
    <div class="bd" style="border-top:1px solid var(--line)"><form method="POST" action="{{ route('projects.statuses.store', $project) }}" class="flex">@csrf<input type="color" name="color" value="#8b5cf6"><input name="name" placeholder="New status" required><label style="display:flex;gap:4px;align-items:center;white-space:nowrap;margin:0"><input type="checkbox" name="is_closed" value="1"> Closed</label><button class="btn primary sm">Add</button></form></div></div>
  <div class="card"><div class="hd"><h2>Danger zone</h2></div><div class="bd flex">
    <form method="POST" action="{{ route('projects.archive', $project) }}">@csrf<button class="btn">{{ $project->is_archived ? 'Restore' : 'Archive' }}</button></form>
    <form method="POST" action="{{ route('projects.destroy', $project) }}" data-confirm-submit="Delete this project and all its data?">@csrf @method('DELETE')<button class="btn danger">Delete project</button></form></div></div>
</div></div>
@endsection
