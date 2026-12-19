@extends('layouts.project')
@section('actions')@if($project->canManage(auth()->user()))<form method="POST" action="{{ route('projects.topics.update', [$project, $topic]) }}">@csrf @method('PUT')<input type="hidden" name="pinned" value="{{ $topic->pinned ? 0 : 1 }}"><button class="btn">{{ $topic->pinned ? 'Unpin' : 'Pin' }}</button></form>@endif
@if($topic->user_id === auth()->id() || $project->canManage(auth()->user()))<form method="POST" action="{{ route('projects.topics.destroy', [$project, $topic]) }}" data-confirm-submit="Delete topic?">@csrf @method('DELETE')<button class="btn danger">Delete</button></form>@endif @endsection
@section('body')
<div class="card"><div class="bd"><h1>{{ $topic->title }}</h1><div class="muted sm mb">{{ $topic->user?->name }} · {{ $topic->created_at->diffForHumans() }}</div><div style="white-space:pre-wrap">{{ $topic->body }}</div></div></div>
@include('partials.attachments', ['item' => $topic, 'type' => 'topic', 'canUpload' => $project->canContribute(auth()->user())])
@include('partials.comments', ['item' => $topic, 'type' => 'topic', 'canComment' => $project->canContribute(auth()->user()) && !$topic->locked])
@endsection
