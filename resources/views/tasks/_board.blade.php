@php $canEdit = $project->canContribute(auth()->user()) && !auth()->user()->isClient(); @endphp
<div class="board">@foreach($lanes as $lane)
  <div class="lane" data-status="{{ $lane['status']->id }}"><h3><span style="color:{{ $lane['status']->color }}">● {{ $lane['status']->name }}</span><span class="muted">{{ $lane['tasks']->count() }}</span></h3>
    <div class="cards">@foreach($lane['tasks'] as $t)
      <div class="kcard" @if($canEdit) draggable="true" data-move="{{ route('projects.tasks.move', [$project, $t]) }}" @endif data-id="{{ $t->id }}">
        <a href="{{ route('projects.tasks.show', [$project, $t]) }}">{{ $t->name }}</a>
        <div class="flex between sm muted" style="margin-top:8px"><span>{{ $t->key_label }}</span><span class="flex">@include('partials.prio', ['p' => $t->priority])<x-partials.due :date="$t->due_date" :closed="$t->is_closed"/></span></div>
        <div style="margin-top:6px">@include('partials.avatars', ['users' => $t->assignees])</div>
        @if($canEdit)<select class="move-sel" data-move="{{ route('projects.tasks.move', [$project, $t]) }}" aria-label="Move to status">@foreach($lanes as $ln)<option value="{{ $ln['status']->id }}" @selected($ln['status']->id === $t->status_id)>{{ $ln['status']->name }}</option>@endforeach</select>@endif</div>
    @endforeach</div></div>
@endforeach</div>
