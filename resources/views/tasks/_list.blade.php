@php $canEdit = $project->canContribute(auth()->user()) && !auth()->user()->isClient(); @endphp
<div class="trow hd"><span><input type="checkbox" class="bulk-all"></span><span></span><span>Key</span><span>Task</span><span class="hide-m">Owner</span><span class="hide-m">Status</span><span class="hide-m">Priority</span><span class="hide-m">Due</span><span class="hide-m">Est.</span><span></span></div>
@php $blocks = $grouped->all(); if($loose->count()) { $blocks[] = ['list' => null, 'tasks' => $loose]; } @endphp
<div class="tl-wrap">
@foreach($blocks as $b)
  <div class="card mb flush" style="overflow:hidden">
    <div class="tl-head"><b>{{ $b['list']?->name ?? 'No list' }}</b>@if($b['list']?->milestone)<span class="badge">{{ $b['list']->milestone->name }}</span>@endif @if($b['list']?->flag==='external')<span class="badge info">External</span>@endif
      <span class="muted sm">{{ $b['tasks']->count() }} tasks</span><span class="grow"></span>
      @if($canEdit && $b['list'])<button class="btn sm" type="button" data-quickadd="qa-{{ $b['list']->id }}"><x-icon name="plus"/> Add task</button>
        <button class="btn sm ghost" data-modal="tl-modal" data-action="{{ route('projects.task-lists.update', [$project, $b['list']]) }}" data-method="PUT" data-title="Edit task list" data-delete="{{ route('projects.task-lists.destroy', [$project, $b['list']]) }}" data-fill="{{ json_encode(['name'=>$b['list']->name,'flag'=>$b['list']->flag,'milestone_id'=>$b['list']->milestone_id]) }}">Edit</button>@endif</div>
    @if($canEdit && $b['list'])<form id="qa-{{ $b['list']->id }}" method="POST" action="{{ route('projects.tasks.store', $project) }}" class="flex" style="display:none;padding:8px 14px;border-bottom:1px solid var(--line)" data-keep-scroll>@csrf<input type="hidden" name="task_list_id" value="{{ $b['list']->id }}"><input name="name" placeholder="Task name, press Enter" required><button class="btn primary sm">Add</button></form>@endif
    @forelse($b['tasks'] as $t)
      @include('tasks._row', ['t' => $t])
      @foreach($t->subtasks as $st)@include('tasks._row', ['t' => $st, 'sub' => true])@endforeach
    @empty<div class="empty" style="padding:14px">No tasks.</div>@endforelse
  </div>
@endforeach
</div>
