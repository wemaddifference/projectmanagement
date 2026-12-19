@extends('layouts.project')
@php $canEdit = $project->canContribute(auth()->user()) && !auth()->user()->isClient(); @endphp
@section('actions')@if($canEdit)<button class="btn" data-modal="tl-modal" data-action="{{ route('projects.task-lists.store', $project) }}" data-method="POST" data-title="New task list"><x-icon name="plus"/> Task list</button>
<button class="btn primary" data-modal="task-modal"><x-icon name="plus"/> New task</button>@endif @endsection
@section('body')
<div class="flex between wrap mb">
  <div class="chips">@foreach(['list'=>['list','List'],'board'=>['board','Board'],'gantt'=>['gantt','Gantt']] as $k=>[$ic,$l])<a class="chip {{ $view===$k ? 'on' : '' }}" href="{{ route('projects.tasks.index', array_merge(['project'=>$project->id], request()->query(), ['view'=>$k])) }}"><x-icon :name="$ic" style="width:13px;height:13px"/> {{ $l }}</a>@endforeach</div>
  <form class="flex wrap" method="GET" action="{{ route('projects.tasks.index', $project) }}"><input type="hidden" name="view" value="{{ $view }}">
    <input name="q" placeholder="Search…" value="{{ request('q') }}" style="width:150px">
    <select name="assignee" class="mini" data-autosubmit><option value="">Anyone</option><option value="me" @selected(request('assignee')==='me')>Me</option><option value="none" @selected(request('assignee')==='none')>Unassigned</option>@foreach($members as $m)<option value="{{ $m->id }}" @selected(request('assignee')==$m->id)>{{ $m->name }}</option>@endforeach</select>
    <select name="priority" class="mini" data-autosubmit><option value="">Any priority</option>@foreach(\App\Models\Task::PRIORITIES as $k=>$l)<option value="{{ $k }}" @selected(request('priority')===$k)>{{ $l }}</option>@endforeach</select>
    <select name="show" class="mini" data-autosubmit><option value="">All tasks</option><option value="open" @selected(request('show')==='open')>Open</option><option value="overdue" @selected(request('show')==='overdue')>Overdue</option></select></form>
</div>
@if($view==='list')@include('tasks._list')@elseif($view==='board')@include('tasks._board')@else @include('tasks._gantt')@endif

@if($canEdit)
<div id="bulkbar" class="bulkbar"><span class="cnt">0 selected</span>
  <form method="POST" action="{{ route('projects.tasks.bulk', $project) }}" class="flex" data-keep-scroll>@csrf
    <select name="action"><option value="status">Set status</option><option value="assign">Assign to</option><option value="priority">Set priority</option><option value="list">Move to list</option><option value="delete">Delete</option></select>
    <select name="value" data-for="status">@foreach($project->statuses as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select>
    <select name="value" data-for="assign"><option value="">Unassigned</option>@foreach($members as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select>
    <select name="value" data-for="priority">@foreach(\App\Models\Task::PRIORITIES as $k=>$l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select>
    <select name="value" data-for="list">@foreach($lists as $l)<option value="{{ $l->id }}">{{ $l->name }}</option>@endforeach</select>
    <button class="btn primary sm">Apply</button></form></div>

<x-modal id="task-modal" title="New task" :action="route('projects.tasks.store', $project)" wide submit="Create task">
  @include('tasks._form', ['task' => null])
</x-modal>
<x-modal id="tl-modal" title="Task list" :action="route('projects.task-lists.store', $project)" delete>
  <div class="f"><label>Name *</label><input name="name" required></div>
  <div class="row2"><div class="f"><label>Milestone</label><select name="milestone_id"><option value="">—</option>@foreach($project->milestones as $m)<option value="{{ $m->id }}">{{ $m->name }}</option>@endforeach</select></div>
  <div class="f"><label>Visibility</label><select name="flag"><option value="internal">Internal</option><option value="external">External</option></select></div></div></x-modal>
@endif
@endsection
