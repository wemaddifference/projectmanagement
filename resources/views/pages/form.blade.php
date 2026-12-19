@extends('layouts.project')
@section('body')
<form method="POST" class="card" action="{{ $page->exists ? route('projects.pages.update', [$project, $page]) : route('projects.pages.store', $project) }}">@csrf @if($page->exists) @method('PUT') @endif
<div class="bd"><div class="f"><label>Title *</label><input name="title" value="{{ old('title', $page->title) }}" required></div>
<div class="f"><label>Parent page</label><select name="parent_id"><option value="">None</option>@foreach($pages as $p)<option value="{{ $p->id }}" @selected(old('parent_id', $page->parent_id)==$p->id)>{{ $p->title }}</option>@endforeach</select></div>
<div class="f"><label>Content</label><textarea name="content" style="min-height:320px">{{ old('content', $page->content) }}</textarea></div>
<button class="btn primary">Save page</button> <a class="btn" href="{{ route('projects.pages.index', $project) }}">Cancel</a></div></form>
@endsection
