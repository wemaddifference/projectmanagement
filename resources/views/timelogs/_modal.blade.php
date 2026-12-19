{{-- vars: $project (nullable), $projects (for global), $tasks, $bugs --}}
<x-modal id="log-modal" title="Log time" :action="$project ? route('projects.time-logs.store', $project) : ''" submit="Save">
  @if(!$project)<div class="f"><label>Project</label><select name="_project" id="log-project" required>@foreach($projects as $p)<option value="{{ $p->id }}" data-url="{{ route('projects.time-logs.store', $p) }}">{{ $p->name }}</option>@endforeach</select></div>@endif
  <div class="row2"><div class="f"><label>Date</label><input type="date" name="log_date" value="{{ today()->format('Y-m-d') }}" required></div><div class="f"><label>Time (1:30, 1.5, 90m, 2h 15m)</label><input name="duration" required></div></div>
  @if($project)<div class="f"><label>Task / bug</label><select name="loggable"><option value="">General</option>@foreach($tasks as $t)<option value="task:{{ $t->id }}">{{ $project->key }}-{{ $t->number }} {{ $t->name }}</option>@endforeach @foreach($bugs as $b)<option value="bug:{{ $b->id }}">{{ $project->key }}-B{{ $b->number }} {{ $b->title }}</option>@endforeach</select></div>@endif
  <div class="f"><label>Notes</label><input name="notes"></div>
  <label style="display:flex;gap:6px;align-items:center;font-weight:500"><input type="hidden" name="billable" value="0"><input type="checkbox" name="billable" value="1" checked> Billable</label>
</x-modal>
