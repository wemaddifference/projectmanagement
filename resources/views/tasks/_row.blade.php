{{-- vars: $t, $project, $members, $sub (bool) --}}
@php $canEdit = $project->canContribute(auth()->user()) && !auth()->user()->isClient(); @endphp
<div class="trow {{ $t->is_closed ? 'done' : '' }} {{ !empty($sub) ? 'sub' : '' }}">
  <span>@if($canEdit)<input type="checkbox" class="bulk-cb" value="{{ $t->id }}">@endif</span>
  <span>@if($canEdit)<form method="POST" action="{{ route('projects.tasks.toggle', [$project, $t]) }}" data-keep-scroll>@csrf<button class="chk {{ $t->is_closed ? 'on' : '' }}" title="Toggle complete"><x-icon name="check" style="width:11px;height:11px"/></button></form>@else<span class="chk {{ $t->is_closed ? 'on' : '' }}"></span>@endif</span>
  <span class="muted sm">{{ $t->key_label }}</span>
  <span class="nm"><a href="{{ route('projects.tasks.show', [$project, $t]) }}">{{ $t->name }}</a>
    @if($t->subtasks_count ?? 0)<span class="muted sm"> · {{ $t->subtasks->where('status.is_closed', true)->count() }}/{{ $t->subtasks_count }}</span>@endif
    @foreach($t->tags as $tag)<span class="badge info">{{ $tag->name }}</span>@endforeach
    @if($t->recurrence)<span class="badge">↻ {{ $t->recurrence }}</span>@endif
    @if($t->dependencies->contains(fn($d) => !$d->is_closed))<span class="badge warn" title="Blocked by dependency">Blocked</span>@endif</span>
  <span class="hide-m">@include('partials.avatars', ['users' => $t->assignees])</span>
  <span class="hide-m">@if($canEdit)<form method="POST" action="{{ route('projects.tasks.update', [$project, $t]) }}" data-keep-scroll>@csrf @method('PUT')
    <select name="status_id" class="mini" data-autosubmit>@foreach($project->statuses as $s)<option value="{{ $s->id }}" @selected($t->status_id===$s->id)>{{ $s->name }}</option>@endforeach</select></form>
    @else<span class="badge">{{ $t->status?->name }}</span>@endif</span>
  <span class="hide-m">@include('partials.prio', ['p' => $t->priority])</span>
  <span class="hide-m"><x-partials.due :date="$t->due_date" :closed="$t->is_closed"/></span>
  <span class="hide-m muted sm">{{ $t->estimated_hours ? rtrim(rtrim(number_format($t->estimated_hours,1),'0'),'.').'h' : '' }}</span>
  <span class="dd">@if($canEdit)<button class="btn ghost sm" data-dd type="button">⋯</button><div class="dd-m">
    <form method="POST" action="{{ route('projects.tasks.duplicate', [$project, $t]) }}">@csrf<button>Duplicate</button></form>
    <form method="POST" action="{{ route('projects.tasks.destroy', [$project, $t]) }}" data-confirm-submit="Delete this task?" data-keep-scroll>@csrf @method('DELETE')<button style="color:var(--bad)">Delete</button></form></div>@endif</span>
</div>
