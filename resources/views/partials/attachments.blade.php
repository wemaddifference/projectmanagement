{{-- vars: $item, $type, $project, $canUpload --}}
<div class="card mt"><div class="hd"><h3>Attachments ({{ $item->attachments->count() }})</h3></div><div class="bd">
@forelse($item->attachments as $a)
  <div class="flex between mb" style="margin-bottom:8px"><span class="flex"><x-icon name="paperclip"/><a href="{{ route('attachments.download', $a) }}">{{ $a->name }}</a><span class="muted sm">{{ $a->human_size }} · {{ $a->user?->name }}</span></span>
  @if($a->user_id === auth()->id() || $project->canManage(auth()->user()))<form method="POST" action="{{ route('attachments.destroy', $a) }}" data-confirm-submit="Remove file?">@csrf @method('DELETE')<button class="btn ghost sm">✕</button></form>@endif</div>
@empty<div class="muted">No files.</div>@endforelse
@if($canUpload)<form method="POST" action="{{ route('attachments.store') }}" enctype="multipart/form-data" class="flex mt">@csrf<input type="hidden" name="type" value="{{ $type }}"><input type="hidden" name="id" value="{{ $item->id }}"><input type="file" name="file" required><button class="btn">Upload</button></form>@endif
</div></div>
