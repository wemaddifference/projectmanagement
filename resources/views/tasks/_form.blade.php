{{-- vars: $project, $members, $lists, $task (nullable) --}}
@php $v = fn($k, $d = '') => old($k, $task?->{$k} ?? $d); @endphp
<div class="f"><label>Task name *</label><input name="name" value="{{ $v('name') }}" required></div>
<div class="f"><label>Description</label><textarea name="description">{{ $v('description') }}</textarea></div>
<div class="row3">
  <div class="f"><label>List</label><select name="task_list_id"><option value="">—</option>@foreach($lists as $l)<option value="{{ $l->id }}" @selected($v('task_list_id') == $l->id)>{{ $l->name }}</option>@endforeach</select></div>
  <div class="f"><label>Status</label><select name="status_id">@foreach($project->statuses as $s)<option value="{{ $s->id }}" @selected($v('status_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
  <div class="f"><label>Priority</label><select name="priority">@foreach(\App\Models\Task::PRIORITIES as $k=>$l)<option value="{{ $k }}" @selected($v('priority','none') === $k)>{{ $l }}</option>@endforeach</select></div></div>
<div class="row3">
  <div class="f"><label>Start</label><input type="date" name="start_date" value="{{ $task?->start_date?->format('Y-m-d') ?? old('start_date') }}"></div>
  <div class="f"><label>Due</label><input type="date" name="due_date" value="{{ $task?->due_date?->format('Y-m-d') ?? old('due_date') }}"></div>
  <div class="f"><label>Estimate (hours)</label><input type="number" step="0.25" min="0" name="estimated_hours" value="{{ $v('estimated_hours', 0) }}"></div></div>
<div class="row3">
  <div class="f"><label>Repeat</label><select name="recurrence"><option value="">Never</option>@foreach(\App\Models\Task::RECURRENCES as $k=>$l)<option value="{{ $k }}" @selected($v('recurrence') === $k)>{{ $l }}</option>@endforeach</select></div>
  <div class="f"><label>Repeat until</label><input type="date" name="recurrence_until" value="{{ $task?->recurrence_until?->format('Y-m-d') }}"></div>
  <div class="f"><label>Tags (comma separated)</label><input name="tags" value="{{ $task ? $task->tags->pluck('name')->join(', ') : old('tags') }}"></div></div>
<div class="f"><label>Owners</label><div class="chips"><input type="hidden" name="_assignees" value="1">@foreach($members as $m)<label style="display:inline-flex;gap:5px;align-items:center;font-weight:500"><input type="checkbox" name="assignees[]" value="{{ $m->id }}" @checked($task && $task->assignees->contains('id',$m->id))> {{ $m->name }}</label>@endforeach</div></div>
<label style="display:flex;gap:6px;align-items:center;font-weight:500"><input type="hidden" name="billable" value="0"><input type="checkbox" name="billable" value="1" @checked($task ? $task->billable : true)> Billable</label>
