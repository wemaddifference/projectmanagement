@extends('layouts.project')
@section('actions')@if($project->canContribute(auth()->user()))<a class="btn" href="{{ route('projects.pages.create', [$project, 'parent'=>$page->id]) }}">Add sub-page</a><a class="btn" href="{{ route('projects.pages.edit', [$project, $page]) }}"><x-icon name="edit"/> Edit</a>
<form method="POST" action="{{ route('projects.pages.destroy', [$project, $page]) }}" data-confirm-submit="Delete page?">@csrf @method('DELETE')<button class="btn danger">Delete</button></form>@endif @endsection
@section('body')
<div class="grid g-main"><div class="card"><div class="bd"><div class="muted sm">@if($page->parent)<a href="{{ route('projects.pages.show', [$project, $page->parent]) }}">{{ $page->parent->title }}</a> / @endif</div><h1>{{ $page->title }}</h1><div class="muted sm mb">{{ $page->user?->name }} · updated {{ $page->updated_at->diffForHumans() }}</div><div class="page-body">{{ $page->content }}</div></div></div>
<div class="card"><div class="hd"><h3>All pages</h3></div><div class="bd tree">@foreach($tree as $p)@include('pages._node', ['p' => $p])@endforeach</div></div></div>
@endsection
