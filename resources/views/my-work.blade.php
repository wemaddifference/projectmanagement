@extends('layouts.app')
@section('title','My Work')
@section('content')
<div class="page-h"><h1>My Work</h1>
  <div class="chips">@foreach(['open'=>'Open','closed'=>'Closed','created'=>'Created by me'] as $k=>$l)<a class="chip {{ $show === $k ? 'on' : '' }}" href="{{ route('my-work', ['show'=>$k]) }}">{{ $l }}</a>@endforeach</div></div>
@php $any = collect($groups)->flatten(1)->isNotEmpty(); @endphp
@if(!$any)<div class="card"><div class="empty">Nothing here.</div></div>@endif
@foreach($groups as $label => $items)@if($items->count())
<div class="card mb"><div class="hd"><h3>{{ $label }} <span class="muted">({{ $items->count() }})</span></h3></div>
  @foreach($items as $t)
  <div class="flex between" style="padding:9px 16px;border-bottom:1px solid var(--line)">
    <div><a href="{{ route('projects.tasks.show', [$t->project_id, $t->id]) }}"><b>{{ $t->name }}</b></a><div class="muted sm">{{ $t->project->name }} · {{ $t->key_label }} · <span class="badge" style="background:{{ $t->status?->color }}22;color:{{ $t->status?->color }}">{{ $t->status?->name }}</span></div></div>
    <div class="flex">@include('partials.prio', ['p' => $t->priority])<x-partials.due :date="$t->due_date" :closed="$t->is_closed"/></div></div>
  @endforeach</div>
@endif @endforeach
@endsection
