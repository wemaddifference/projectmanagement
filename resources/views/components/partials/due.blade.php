@props(['date', 'closed' => false])
@if($date)<span class="due {{ !$closed && $date->isPast() && !$date->isToday() ? 'over' : ($date->isToday() && !$closed ? 'today' : '') }}">{{ $date->format('M j') }}</span>@else<span class="muted">—</span>@endif
