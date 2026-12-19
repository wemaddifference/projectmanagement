@extends('layouts.app')
@section('title','Projects')
@section('content')
<div class="page-h"><h1>Projects</h1>
  <div class="flex wrap">
    <form class="flex" action="{{ route('projects.index') }}"><input type="hidden" name="filter" value="{{ $filter }}"><input name="q" placeholder="Search projects" value="{{ request('q') }}" style="width:200px"></form>
    @if(auth()->user()->canCreateProjects())
      <button class="btn" data-modal="grp-modal"><x-icon name="folder"/> Groups</button>
      <button class="btn primary" data-modal="new-project" id="new"><x-icon name="plus"/> New project</button>@endif
  </div></div>
<div class="chips mb">@foreach(['active'=>'Active','all'=>'All','mine'=>'Owned by me','archived'=>'Archived','templates'=>'Templates'] as $k=>$l)<a class="chip {{ $filter === $k ? 'on' : '' }}" href="{{ route('projects.index', ['filter'=>$k]) }}">{{ $l }}</a>@endforeach
  @foreach($groups as $g)<a class="chip {{ request('group') == $g->id ? 'on' : '' }}" href="{{ route('projects.index', ['filter'=>$filter,'group'=>$g->id]) }}">{{ $g->name }}</a>@endforeach</div>
@if($projects->isEmpty())<div class="card"><div class="empty">No projects here yet.</div></div>@endif
<div class="grid g3">@foreach($projects as $p)
  <div class="card" style="border-top:4px solid {{ $p->color }}"><div class="bd">
    <div class="flex between"><a href="{{ route('projects.show', $p) }}" style="font-weight:700;font-size:15px;color:inherit">{{ $p->name }}</a><span class="badge {{ $p->status === 'active' ? 'ok' : 'warn' }}">{{ $p->status_label }}</span></div>
    <div class="muted sm" style="margin:2px 0 10px">{{ $p->key }}@if($p->group) · {{ $p->group->name }}@endif @if($p->is_template)· Template @endif</div>
    <div class="prog"><i style="width:{{ $p->progress_cache }}%"></i></div>
    <div class="flex between sm muted" style="margin-top:6px"><span>{{ $p->progress_cache }}% · {{ $p->open_tasks }} open tasks</span><span>{{ $p->end_date?->format('M j, Y') }}</span></div>
    <div class="flex between" style="margin-top:12px">@include('partials.avatars', ['users' => $p->members])<span class="muted sm">Owner: {{ $p->owner?->name }}</span></div>
  </div></div>
@endforeach</div>

@if(auth()->user()->canCreateProjects())
<x-modal id="new-project" title="New project" :action="route('projects.store')" wide submit="Create project">
  <div class="row2"><div class="f"><label>Name *</label><input name="name" required></div><div class="f"><label>Key (e.g. WEB)</label><input name="key" maxlength="10"></div></div>
  <div class="f"><label>Description</label><textarea name="description"></textarea></div>
  <div class="row3"><div class="f"><label>Group</label><select name="project_group_id"><option value="">—</option>@foreach($groups as $g)<option value="{{ $g->id }}">{{ $g->name }}</option>@endforeach</select></div>
    <div class="f"><label>Start</label><input type="date" name="start_date"></div><div class="f"><label>End</label><input type="date" name="end_date"></div></div>
  <div class="row3"><div class="f"><label>Budget</label><input type="number" step="0.01" name="budget"></div><div class="f"><label>Hourly rate</label><input type="number" step="0.01" name="hourly_rate"></div><div class="f"><label>Color</label><input type="color" name="color" value="#4f7cff"></div></div>
  @if($templates->count())<div class="f"><label>Start from template</label><select name="template_id"><option value="">Blank project</option>@foreach($templates as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select></div>@endif
  <div class="f"><label>Team members</label><div class="chips">@foreach($users as $u)@if($u->id !== auth()->id())<label style="display:inline-flex;gap:5px;align-items:center;font-weight:500"><input type="checkbox" name="members[]" value="{{ $u->id }}"> {{ $u->name }}</label>@endif @endforeach</div></div>
</x-modal>
<x-modal id="grp-modal" title="Project groups" :action="route('project-groups.store')" submit="Add group">
  @foreach($groups as $g)<div class="flex between mb" style="margin-bottom:8px"><span>{{ $g->name }}</span><button type="submit" class="btn danger sm" formaction="{{ route('project-groups.destroy', $g->id) }}" formnovalidate name="_method" value="DELETE">Remove</button></div>@endforeach
  <div class="f"><label>New group name</label><input name="name"></div>
</x-modal>
@endif
@endsection
