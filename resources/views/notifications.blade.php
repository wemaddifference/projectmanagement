@extends('layouts.app')
@section('title','Notifications')
@section('content')
<div class="page-h"><h1>Notifications</h1><form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn">Mark all read</button></form></div>
<div class="card">@forelse($items as $n)
  <a href="{{ route('notifications.open', $n->id) }}" class="flex" style="padding:11px 16px;border-bottom:1px solid var(--line);color:inherit;background:{{ $n->read_at ? '#fff' : '#f3f7ff' }}"><x-icon :name="$n->data['icon'] ?? 'bell'"/><div class="grow">{{ $n->data['message'] }}<div class="muted sm">{{ $n->created_at->diffForHumans() }}</div></div>@unless($n->read_at)<span class="badge info">new</span>@endunless</a>
@empty<div class="empty">You're all caught up.</div>@endforelse</div>
@endsection
