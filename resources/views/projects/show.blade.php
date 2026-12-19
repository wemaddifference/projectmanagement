@extends('layouts.project')
@section('actions')
@if($canManage)
  <a class="btn" href="{{ route('projects.edit', $project) }}"><x-icon name="settings"/> Settings</a>
  <div class="dd"><button class="btn" data-dd type="button">More ▾</button><div class="dd-m">
    <button type="button" data-modal="clone-modal">Clone project</button><button type="button" data-modal="tpl-modal">Save as template</button>
    <form method="POST" action="{{ route('projects.archive', $project) }}">@csrf<button>{{ $project->is_archived ? 'Restore' : 'Archive' }}</button></form></div></div>
@endif
@endsection
@section('body')
<div class="grid g4 mb">
  <div class="card stat"><div class="l">Progress</div><div class="n">{{ $total ? round($closed/$total*100) : 0 }}%</div><div class="prog"><i style="width:{{ $total ? round($closed/$total*100) : 0 }}%"></i></div></div>
  <div class="card stat"><div class="l">Tasks</div><div class="n">{{ $closed }}/{{ $total }}</div><div class="muted sm">{{ $overdue }} overdue</div></div>
  @unless(auth()->user()->isClient())
  <div class="card stat"><div class="l">Open bugs</div><div class="n">{{ $openBugs }}</div></div>
  <div class="card stat"><div class="l">Logged time</div><div class="n">@hours($loggedMinutes)</div>@if($project->budget)<div class="muted sm">{{ number_format($budgetUsed) }} / {{ number_format($project->budget) }} budget</div>@endif</div>
  @endunless
</div>
<div class="grid g-main">
  <div>
    <div class="card mb"><div class="hd"><h2>About</h2></div><div class="bd">
      <p style="margin-top:0;white-space:pre-wrap">{{ $project->description ?: 'No description yet.' }}</p>
      <dl class="kv"><dt>Owner</dt><dd>{{ $project->owner?->name }}</dd><dt>Dates</dt><dd>{{ $project->start_date?->format('M j, Y') ?? '—' }} → {{ $project->end_date?->format('M j, Y') ?? '—' }}</dd>@if($project->group)<dt>Group</dt><dd>{{ $project->group->name }}</dd>@endif</dl></div></div>
    <div class="card mb"><div class="hd"><h2>Tasks by status</h2></div><div class="bd">
      @foreach($byStatus as $row)<div class="bar-row"><span class="lbl">{{ $row['status']->name }}</span><div class="bar prog"><i style="width:{{ $total ? $row['count']/$total*100 : 0 }}%;background:{{ $row['status']->color }}"></i></div><span class="val">{{ $row['count'] }}</span></div>@endforeach</div></div>
    <div class="card"><div class="hd"><h2>Activity</h2></div>
      @forelse($activities as $a)<div style="padding:9px 16px;border-bottom:1px solid var(--line)" class="sm"><b>{{ $a->user?->name ?? 'System' }}</b> {{ $a->description }} <span class="muted">· {{ $a->created_at->diffForHumans() }}</span></div>@empty<div class="empty">No activity yet</div>@endforelse</div>
  </div>
  <div>
    <div class="card mb"><div class="hd"><h2>Milestones</h2><a class="sm" href="{{ route('projects.milestones.index', $project) }}">Manage</a></div>
      @forelse($milestones as $m)<div style="padding:10px 16px;border-bottom:1px solid var(--line)"><div class="flex between"><b>{{ $m->name }}</b>@if($m->completed_at)<span class="badge ok">Done</span>@elseif($m->is_overdue)<span class="badge bad">Overdue</span>@endif</div><div class="muted sm">{{ $m->end_date?->format('M j, Y') }}</div></div>@empty<div class="empty">No milestones</div>@endforelse</div>
    <div class="card"><div class="hd"><h2>Team</h2></div><div class="bd">@foreach($project->members as $m)<div class="flex" style="margin-bottom:8px"><x-avatar :user="$m"/><div><div>{{ $m->name }}</div><div class="muted sm">{{ ucfirst($m->pivot->role) }}</div></div></div>@endforeach</div></div>
  </div>
</div>
@if($canManage)
<x-modal id="clone-modal" title="Clone project" :action="route('projects.clone', $project)" submit="Clone">
  <div class="f"><label>New name</label><input name="name" value="{{ $project->name }} (copy)" required></div><div class="f"><label>New start date (shifts all dates)</label><input type="date" name="start_date"></div>
  <label style="display:flex;gap:6px;align-items:center;font-weight:500"><input type="checkbox" name="keep_assignees" value="1"> Keep task assignees</label></x-modal>
<x-modal id="tpl-modal" title="Save as template" :action="route('projects.save-template', $project)" submit="Save template"><div class="f"><label>Template name</label><input name="name" value="{{ $project->name }} Template" required></div></x-modal>
@endif
@endsection
