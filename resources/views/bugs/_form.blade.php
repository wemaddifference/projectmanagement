@php $v = fn($k, $d = '') => old($k, $bug?->{$k} ?? $d); @endphp
<div class="f"><label>Title *</label><input name="title" value="{{ $v('title') }}" required></div>
<div class="f"><label>Description / steps to reproduce</label><textarea name="description">{{ $v('description') }}</textarea></div>
<div class="row3"><div class="f"><label>Severity</label><select name="severity">@foreach(\App\Models\Bug::SEVERITIES as $k=>$l)<option value="{{ $k }}" @selected($v('severity','minor')===$k)>{{ $l }}</option>@endforeach</select></div>
  <div class="f"><label>Status</label><select name="status">@foreach(\App\Models\Bug::STATUSES as $k=>$l)<option value="{{ $k }}" @selected($v('status','open')===$k)>{{ $l }}</option>@endforeach</select></div>
  <div class="f"><label>Classification</label><select name="classification">@foreach(\App\Models\Bug::CLASSIFICATIONS as $k=>$l)<option value="{{ $k }}" @selected($v('classification','other')===$k)>{{ $l }}</option>@endforeach</select></div></div>
<div class="row3"><div class="f"><label>Reproducible</label><select name="reproducible">@foreach(\App\Models\Bug::REPRODUCIBLE as $k=>$l)<option value="{{ $k }}" @selected($v('reproducible','always')===$k)>{{ $l }}</option>@endforeach</select></div>
  <div class="f"><label>Module</label><input name="module" value="{{ $v('module') }}"></div><div class="f"><label>Due</label><input type="date" name="due_date" value="{{ $bug?->due_date?->format('Y-m-d') }}"></div></div>
<div class="row2"><div class="f"><label>Assignee</label><select name="assignee_id"><option value="">—</option>@foreach($members as $m)<option value="{{ $m->id }}" @selected($v('assignee_id')==$m->id)>{{ $m->name }}</option>@endforeach</select></div>
  <div class="f"><label>Milestone</label><select name="milestone_id"><option value="">—</option>@foreach($milestones as $m)<option value="{{ $m->id }}" @selected($v('milestone_id')==$m->id)>{{ $m->name }}</option>@endforeach</select></div></div>
