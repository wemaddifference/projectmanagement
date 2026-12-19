@extends('layouts.app')
@section('title', $project->name)
@section('content')
@php $role = $project->roleFor(auth()->user()); $cl = auth()->user()->isClient(); @endphp
<div class="page-h">
  <div class="flex"><span class="av lg" style="background:{{ $project->color }};border-radius:10px">{{ \Illuminate\Support\Str::substr($project->key,0,2) }}</span>
    <div><h1>{{ $project->name }}</h1><div class="muted sm">{{ $project->key }} · <span class="badge {{ $project->status === 'active' ? 'ok' : 'warn' }}">{{ $project->status_label }}</span>
      @if($project->is_archived)<span class="badge">Archived</span>@endif @if($project->is_template)<span class="badge info">Template</span>@endif</div></div></div>
  <div class="flex wrap">@yield('actions')</div>
</div>
<nav class="tabs">
  @php $tabs = [['projects.show','Overview','projects.show'],['projects.tasks.index','Tasks','projects.tasks.*'],['projects.milestones.index','Milestones','projects.milestones.*']];
  if(!$cl){ array_push($tabs, ['projects.bugs.index','Bugs','projects.bugs.*'],['projects.timesheet','Time','projects.timesheet'],['projects.documents.index','Documents','projects.documents.*'],['projects.topics.index','Forums','projects.topics.*'],['projects.pages.index','Pages','projects.pages.*'],['projects.expenses.index','Expenses','projects.expenses.*']); }
  $tabs[] = ['projects.calendar','Calendar','projects.calendar'];
  if(!$cl){ $tabs[] = ['projects.members.index','People','projects.members.*']; $tabs[] = ['projects.reports','Reports','projects.reports*']; }
  if($role === 'manager' && !$cl){ $tabs[] = ['projects.invoices.index','Invoices','projects.invoices.*']; }
  @endphp
  @foreach($tabs as [$r,$l,$pat])<a href="{{ route($r, $project) }}" class="{{ request()->routeIs($pat) ? 'on' : '' }}">{{ $l }}</a>@endforeach
</nav>
@yield('body')
@endsection
