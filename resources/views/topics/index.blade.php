@extends('layouts.project')
@section('actions')@if($project->canContribute(auth()->user()))<button class="btn primary" data-modal="topic-modal"><x-icon name="plus"/> New topic</button>@endif @endsection
@section('body')
<div class="card flush">@forelse($topics as $t)<div class="flex between" style="padding:12px 16px;border-bottom:1px solid var(--line)"><div>@if($t->pinned)📌 @endif<a href="{{ route('projects.topics.show', [$project, $t]) }}"><b>{{ $t->title }}</b></a><div class="muted sm">{{ $t->user?->name }} · {{ $t->created_at->diffForHumans() }}</div></div><span class="badge">{{ $t->comments_count }} replies</span></div>
@empty<div class="empty">No discussions yet.</div>@endforelse</div>
<x-modal id="topic-modal" title="New topic" :action="route('projects.topics.store', $project)" submit="Post"><div class="f"><label>Title</label><input name="title" required></div><div class="f"><label>Message</label><textarea name="body" required></textarea></div></x-modal>
@endsection
