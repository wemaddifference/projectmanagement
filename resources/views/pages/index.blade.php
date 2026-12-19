@extends('layouts.project')
@section('actions')@if($project->canContribute(auth()->user()))<a class="btn primary" href="{{ route('projects.pages.create', $project) }}"><x-icon name="plus"/> New page</a>@endif @endsection
@section('body')
<div class="card"><div class="bd tree">@forelse($pages as $p)@include('pages._node', ['p' => $p])@empty<div class="empty">No pages yet. Use pages for project wikis, meeting notes and specs.</div>@endforelse</div></div>
@endsection
