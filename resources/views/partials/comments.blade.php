{{-- vars: $item, $type, $project, $canComment --}}
<div class="card mt"><div class="hd"><h3>Comments ({{ $item->comments->count() }})</h3></div><div class="bd">
@forelse($item->comments as $c)
  <div class="cmt"><x-avatar :user="$c->user"/><div class="b"><div class="flex between"><strong>{{ $c->user?->name ?? 'Deleted user' }}</strong>
    <span class="muted sm">{{ $c->created_at->diffForHumans() }}
    @if($c->user_id === auth()->id() || $project->canManage(auth()->user()))<form method="POST" action="{{ route('comments.destroy', $c) }}" style="display:inline" data-confirm-submit="Delete comment?">@csrf @method('DELETE')<button class="btn ghost sm">✕</button></form>@endif</span></div>
    <div style="white-space:pre-wrap">{{ $c->body }}</div></div></div>
@empty<div class="muted">No comments yet.</div>@endforelse
@if($canComment)
<form method="POST" action="{{ route('comments.store') }}" class="mt">@csrf<input type="hidden" name="type" value="{{ $type }}"><input type="hidden" name="id" value="{{ $item->id }}">
  <div class="f"><textarea name="body" placeholder="Write a comment…" required></textarea></div><button class="btn primary">Comment</button></form>
@endif</div></div>
