@extends('layouts.app')
@section('content')
<div class="page-h"><div><h1>Hello, {{ explode(' ', auth()->user()->name)[0] }} 👋</h1><div class="muted">{{ now()->format('l, F j') }}</div></div>
  @if(auth()->user()->canCreateProjects())<a class="btn primary" href="{{ route('projects.index') }}#new"><x-icon name="plus"/> New project</a>@endif</div>
<div class="grid g4 mb">
  <div class="card stat"><div class="l">Active projects</div><div class="n">{{ $stats['projects'] }}</div></div>
  <div class="card stat"><div class="l">My open tasks</div><div class="n">{{ $stats['my_tasks'] }}</div></div>
  <div class="card stat"><div class="l">Overdue</div><div class="n" style="color:{{ $stats['overdue'] ? 'var(--bad)' : 'inherit' }}">{{ $stats['overdue'] }}</div></div>
  @unless(auth()->user()->isClient())<div class="card stat"><div class="l">Hours this week</div><div class="n">{{ $stats['week_hours'] }}</div><div class="muted sm">{{ $stats['open_bugs'] }} open bugs</div></div>@endunless
</div>
<div class="grid g-main">
  <div>
    <div class="card mb"><div class="hd"><h2>My tasks</h2><a href="{{ route('my-work') }}" class="sm">View all</a></div>
      @forelse($myTasks as $t)
      <div class="flex between" style="padding:10px 16px;border-bottom:1px solid var(--line)"><div><a href="{{ route('projects.tasks.show', [$t->project_id, $t->id]) }}"><b>{{ $t->name }}</b></a><div class="muted sm">{{ $t->project->name }} · {{ $t->key_label }}</div></div>
        <div class="flex">@include('partials.prio', ['p' => $t->priority])<x-partials.due :date="$t->due_date"/></div></div>
      @empty<div class="empty">No open tasks assigned to you. 🎉</div>@endforelse
    </div>
    <div class="card"><div class="hd"><h2>Projects</h2><a href="{{ route('projects.index') }}" class="sm">All projects</a></div>
      <div class="bd grid g2">@foreach($projects as $p)
        <a href="{{ route('projects.show', $p) }}" style="color:inherit;text-decoration:none"><div class="card" style="border-left:4px solid {{ $p->color }};padding:12px"><b>{{ $p->name }}</b>
          <div class="muted sm mb" style="margin-bottom:8px">{{ $p->key }} · {{ $p->status_label }}</div><div class="prog"><i style="width:{{ $p->progress_cache }}%"></i></div><div class="sm muted" style="margin-top:4px">{{ $p->progress_cache }}% complete</div></div></a>
      @endforeach</div></div>
  </div>
  <div>
    <div class="card mb"><div class="hd"><h2>Upcoming milestones</h2></div>
      @forelse($milestones as $m)<div style="padding:10px 16px;border-bottom:1px solid var(--line)"><b>{{ $m->name }}</b><div class="muted sm">{{ $m->project->name }} · <x-partials.due :date="$m->end_date"/></div></div>
      @empty<div class="empty">None upcoming</div>@endforelse</div>
    <div class="card"><div class="hd"><h2>Recent activity</h2></div>
      @forelse($activities as $a)<div style="padding:9px 16px;border-bottom:1px solid var(--line)" class="sm"><b>{{ $a->user?->name ?? 'System' }}</b> {{ $a->description }}<div class="muted">{{ $a->project?->name }} · {{ $a->created_at->diffForHumans() }}</div></div>
      @empty<div class="empty">Nothing yet</div>@endforelse</div>
  </div>
</div>
@endsection
