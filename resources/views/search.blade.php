@extends('layouts.app')
@section('title','Search')
@section('content')
<div class="page-h"><h1>Search</h1></div>
<form class="mb" action="{{ route('search') }}"><input name="q" value="{{ $term }}" placeholder="Type at least 2 characters…" autofocus></form>
@if($term !== '' && collect($results)->every->isEmpty())<div class="card"><div class="empty">No results for “{{ $term }}”.</div></div>@endif
@if($results['projects']->count())<div class="card mb"><div class="hd"><h3>Projects</h3></div>@foreach($results['projects'] as $p)<div style="padding:9px 16px;border-bottom:1px solid var(--line)"><a href="{{ route('projects.show',$p) }}">{{ $p->name }}</a> <span class="muted sm">{{ $p->key }}</span></div>@endforeach</div>@endif
@if($results['tasks']->count())<div class="card mb"><div class="hd"><h3>Tasks</h3></div>@foreach($results['tasks'] as $t)<div style="padding:9px 16px;border-bottom:1px solid var(--line)"><a href="{{ route('projects.tasks.show',[$t->project_id,$t->id]) }}">{{ $t->key_label }} {{ $t->name }}</a> <span class="muted sm">· {{ $t->project->name }}</span></div>@endforeach</div>@endif
@if($results['bugs']->count())<div class="card mb"><div class="hd"><h3>Bugs</h3></div>@foreach($results['bugs'] as $b)<div style="padding:9px 16px;border-bottom:1px solid var(--line)"><a href="{{ route('projects.bugs.show',[$b->project_id,$b->id]) }}">{{ $b->key_label }} {{ $b->title }}</a> <span class="muted sm">· {{ $b->project->name }}</span></div>@endforeach</div>@endif
@if($results['documents']->count())<div class="card mb"><div class="hd"><h3>Documents</h3></div>@foreach($results['documents'] as $d)<div style="padding:9px 16px;border-bottom:1px solid var(--line)"><a href="{{ route('projects.documents.show',[$d->project_id,$d->id]) }}">{{ $d->name }}</a> <span class="muted sm">· {{ $d->project->name }}</span></div>@endforeach</div>@endif
@if($results['topics']->count())<div class="card mb"><div class="hd"><h3>Forum topics</h3></div>@foreach($results['topics'] as $d)<div style="padding:9px 16px;border-bottom:1px solid var(--line)"><a href="{{ route('projects.topics.show',[$d->project_id,$d->id]) }}">{{ $d->title }}</a> <span class="muted sm">· {{ $d->project->name }}</span></div>@endforeach</div>@endif
@endsection
