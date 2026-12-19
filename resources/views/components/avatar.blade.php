@props(['user', 'size' => null])
@if($user)<span class="av {{ $size }}" style="background:{{ $user->color ?? '#4f7cff' }}" title="{{ $user->name }}">{{ $user->initials }}</span>@endif
