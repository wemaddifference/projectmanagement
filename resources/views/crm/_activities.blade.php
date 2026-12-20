{{-- vars: $record, $rel (lead|contact|account|deal), $team --}}
<div class="card mt"><div class="hd"><h3>Activities & notes</h3></div><div class="bd">
  <form method="POST" action="{{ route('crm.activities.store') }}" class="mb">@csrf<input type="hidden" name="related" value="{{ $rel }}"><input type="hidden" name="related_id" value="{{ $record->id }}">
    <div class="row3"><div class="f"><label>Type</label><select name="type" onchange="this.form.querySelector('.due-f').style.display=this.value==='note'?'none':''">@foreach(\App\Models\Crm\Activity::TYPES as $k=>$l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
      <div class="f"><label>Subject / note *</label><input name="subject" required></div><div class="f due-f"><label>Due</label><input type="datetime-local" name="due_at"></div></div>
    <div class="row2"><div class="f"><label>Owner</label><select name="owner_id">@foreach($team as $t)<option value="{{ $t->id }}" @selected($t->id === auth()->id())>{{ $t->name }}</option>@endforeach</select></div><div class="f"><label>Details</label><input name="description"></div></div>
    <button class="btn primary sm">Add</button></form>
  @forelse($record->activities as $a)
    <div class="flex" style="padding:9px 0;border-top:1px solid var(--line);align-items:flex-start">
      @if($a->type !== 'note')<form method="POST" action="{{ route('crm.activities.toggle', $a) }}">@csrf<button class="chk {{ $a->completed_at ? 'on' : '' }}" title="Mark done"><x-icon name="check" style="width:11px;height:11px"/></button></form>@else<x-icon name="message"/>@endif
      <div class="grow"><div style="{{ $a->completed_at && $a->type !== 'note' ? 'text-decoration:line-through;color:var(--mute)' : '' }}"><span class="badge">{{ \App\Models\Crm\Activity::TYPES[$a->type] }}</span> <b>{{ $a->subject }}</b></div>
        @if($a->description)<div class="muted sm">{{ $a->description }}</div>@endif
        <div class="muted sm">{{ $a->owner?->name }}@if($a->due_at) · <span class="{{ $a->is_overdue ? 'due over' : '' }}">due {{ $a->due_at->format('M j, H:i') }}</span>@endif · {{ $a->created_at->diffForHumans() }}</div></div>
      <form method="POST" action="{{ route('crm.activities.destroy', $a) }}" data-confirm-submit="Remove this entry?">@csrf @method('DELETE')<button class="btn ghost sm">✕</button></form></div>
  @empty<div class="muted">Nothing logged yet.</div>@endforelse
</div></div>
