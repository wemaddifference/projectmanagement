@php $canEdit = $project->canContribute(auth()->user()) && !auth()->user()->isClient(); $h = max(1,$dated->count()) * 36; @endphp
<div class="card"><div class="gantt">
  <div style="width:{{ $ganttDays * $dayW + 220 }}px;display:flex">
    <div style="width:220px;flex:none;position:sticky;left:0;background:#fff;z-index:4;border-right:1px solid var(--line)"><div class="gh" style="height:46px;padding:14px 10px;font-weight:600">Task</div>
      @foreach($dated as $t)<div class="grow-bg" style="padding:8px 10px;overflow:hidden;white-space:nowrap;text-overflow:ellipsis"><a href="{{ route('projects.tasks.show', [$project, $t]) }}" style="color:inherit">{{ $t->name }}</a></div>@endforeach</div>
    <div style="width:{{ $ganttDays * $dayW }}px;flex:none">
      <div class="gh"><div class="gm">@foreach($ganttMonths as $m)<div style="width:{{ $m['days'] * $dayW }}px">{{ $m['label'] }}</div>@endforeach</div>
        <div class="gd">@for($i=0;$i<$ganttDays;$i++)@php $d = $ganttMin->copy()->addDays($i); @endphp<div class="{{ $d->isWeekend() ? 'we' : '' }}" style="width:{{ $dayW }}px">{{ $d->format('j') }}</div>@endfor</div></div>
      <div class="gbody" style="height:{{ $h }}px" data-dayw="{{ $dayW }}" data-min="{{ $ganttMin->format('Y-m-d') }}">
        @foreach($dated as $t)<div class="grow-bg"></div>@endforeach
        @if($todayLeft !== null)<div class="gtoday" style="left:{{ $todayLeft + $dayW/2 }}px"></div>@endif
        <svg class="gsvg" width="{{ $ganttDays * $dayW }}" height="{{ $h }}"><defs><marker id="ar" markerWidth="8" markerHeight="8" refX="6" refY="3" orient="auto"><path d="M0,0 L6,3 L0,6" fill="#94a3b8"/></marker></defs>
          @foreach($arrows as $a)<path d="M{{ $a['x1'] }},{{ $a['y1'] }} C{{ $a['x1'] + 20 }},{{ $a['y1'] }} {{ $a['x2'] - 20 }},{{ $a['y2'] }} {{ $a['x2'] }},{{ $a['y2'] }}" fill="none" stroke="#94a3b8" stroke-width="1.5" marker-end="url(#ar)"/>@endforeach</svg>
        @foreach($bars as $b)@php $t = $b['task']; @endphp
          <div class="gbar {{ $t->is_closed ? 'closed' : ($t->is_overdue ? 'late' : '') }}" style="left:{{ $b['left'] }}px;width:{{ $b['width'] }}px;top:{{ $b['row'] * 36 }}px"
            data-href="{{ route('projects.tasks.show', [$project, $t]) }}" data-update="{{ route('projects.tasks.update', [$project, $t]) }}" @unless($canEdit) data-ro="1" @endunless>{{ $t->name }}@if($canEdit)<span class="rs"></span>@endif</div>
        @endforeach
      </div></div></div></div></div>
@if($undated->count())<div class="card mt"><div class="hd"><h3>No dates ({{ $undated->count() }})</h3></div><div class="bd">@foreach($undated as $t)<a class="badge" href="{{ route('projects.tasks.show', [$project, $t]) }}" style="margin:2px">{{ $t->name }}</a>@endforeach</div></div>@endif
