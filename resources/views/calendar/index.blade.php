@extends($project ? 'layouts.project' : 'layouts.app')
@php $sec = $project ? 'body' : 'content'; $prevM = $month->copy()->subMonth()->format('Y-m'); $nextM = $month->copy()->addMonth()->format('Y-m'); $base = $project ? route('projects.calendar', $project) : route('calendar'); @endphp
@if($project)@section('actions')<button class="btn primary" data-modal="ev-modal"><x-icon name="plus"/> Event</button>@endsection @endif
@section($sec)
@unless($project)<div class="page-h"><h1>Calendar</h1>@unless(auth()->user()->isClient())<button class="btn primary" data-modal="ev-modal"><x-icon name="plus"/> New event</button>@endunless</div>@endunless
<div class="flex between mb"><div class="chips"><a class="chip" href="{{ $base }}?month={{ $prevM }}">←</a><span class="chip on">{{ $month->format('F Y') }}</span><a class="chip" href="{{ $base }}?month={{ $nextM }}">→</a><a class="chip" href="{{ $base }}">Today</a></div>
  <div class="muted sm"><span style="color:#3b82f6">●</span> Task · <span style="color:#ef4444">●</span> Bug · <span style="color:#f59e0b">●</span> Milestone · <span style="color:#7c5cff">●</span> Event</div></div>
<div class="cal">@foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $dn)<div class="dh">{{ $dn }}</div>@endforeach
@for($d = $start->copy(); $d->lte($end); $d->addDay())
  <div class="day {{ $d->month !== $month->month ? 'out' : '' }} {{ $d->isToday() ? 'today' : '' }}"><span class="dn">{{ $d->format('j') }}</span>
  @foreach(($items[$d->format('Y-m-d')] ?? []) as $it)
    @if(($it['event'] ?? null))@php $e = $it['event']; @endphp
      <a class="ev" href="#" style="background:{{ $it['color'] }}" title="{{ $it['title'] }}" data-modal="ev-modal" data-action="{{ route('events.update', $e) }}" data-method="PUT" data-title="Edit event" data-delete="{{ route('events.destroy', $e) }}"
        data-fill="{{ json_encode(['title'=>$e->title,'description'=>$e->description,'location'=>$e->location,'start_at'=>$e->start_at->format('Y-m-d\TH:i'),'end_at'=>$e->end_at?->format('Y-m-d\TH:i'),'all_day'=>$e->all_day,'color'=>$e->color,'project_id'=>$e->project_id,'attendees'=>$e->attendees->pluck('id')]) }}">{{ $it['title'] }}</a>
    @else<a class="ev {{ $it['done'] ? 'done' : '' }}" href="{{ $it['url'] }}" style="background:{{ $it['color'] }}" title="{{ $it['title'] }} · {{ $it['project'] }}">{{ $it['title'] }}</a>@endif
  @endforeach</div>
@endfor</div>
@unless(auth()->user()->isClient())
<x-modal id="ev-modal" title="Event" :action="route('events.store')" delete>
  <div class="f"><label>Title *</label><input name="title" required></div>
  <div class="row2"><div class="f"><label>Starts *</label><input type="datetime-local" name="start_at" required></div><div class="f"><label>Ends</label><input type="datetime-local" name="end_at"></div></div>
  <div class="row2"><div class="f"><label>Location</label><input name="location"></div><div class="f"><label>Project</label><select name="project_id"><option value="">—</option>@foreach($projects as $p)<option value="{{ $p->id }}" @selected($project && $project->id===$p->id)>{{ $p->name }}</option>@endforeach</select></div></div>
  <div class="f"><label>Description</label><textarea name="description" style="min-height:60px"></textarea></div>
  <div class="row2"><div class="f"><label>Color</label><input type="color" name="color" value="#7c5cff"></div><label style="display:flex;gap:6px;align-items:center;margin-top:22px"><input type="checkbox" name="all_day" value="1"> All day</label></div>
  <div class="f"><label>Attendees</label><div class="chips">@foreach($users as $u)<label style="display:inline-flex;gap:5px;align-items:center;font-weight:500"><input type="checkbox" name="attendees[]" value="{{ $u->id }}"> {{ $u->name }}</label>@endforeach</div></div>
</x-modal>
@endunless
@endsection
