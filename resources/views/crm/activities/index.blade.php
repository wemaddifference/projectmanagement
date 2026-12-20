@extends('layouts.app')
@section('title','Activities')
@section('content')
<div class="page-h"><h1>Activities</h1></div>
@include('crm._nav')
<div class="chips mb">@foreach(['mine'=>'My open','overdue'=>'Overdue','done'=>'Completed','all'=>'Everything'] as $k=>$l)<a class="chip {{ $show===$k ? 'on' : '' }}" href="{{ route('crm.activities.index', ['show'=>$k]) }}">{{ $l }}</a>@endforeach</div>
<div class="card flush"><table><thead><tr><th></th><th>Type</th><th>Subject</th><th>Related to</th><th>Owner</th><th>Due</th></tr></thead><tbody>
@forelse($activities as $a)<tr><td style="width:36px">@if($a->type !== 'note')<form method="POST" action="{{ route('crm.activities.toggle', $a) }}" data-keep-scroll>@csrf<button class="chk {{ $a->completed_at ? 'on' : '' }}"><x-icon name="check" style="width:11px;height:11px"/></button></form>@endif</td><td><span class="badge">{{ \App\Models\Crm\Activity::TYPES[$a->type] }}</span></td><td><b>{{ $a->subject }}</b><div class="muted sm">{{ $a->description }}</div></td><td>@if($a->related_url)<a href="{{ $a->related_url }}">{{ $a->related_label }}</a> <span class="muted sm">({{ class_basename($a->related_type) }})</span>@endif</td><td>{{ $a->owner?->name }}</td><td><span class="{{ $a->is_overdue ? 'due over' : '' }}">{{ $a->due_at?->format('M j, H:i') }}</span></td></tr>
@empty<tr><td colspan="6" class="empty">Nothing here.</td></tr>@endforelse</tbody></table></div>
@endsection
