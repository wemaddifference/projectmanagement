<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="theme-color" content="#151a2b"><link rel="manifest" href="/manifest.json">
<meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent"><meta name="apple-mobile-web-app-title" content="ProjectHub">
<link rel="apple-touch-icon" href="/icons/apple-touch-icon.png"><link rel="icon" type="image/png" href="/icons/icon-192.png">
<title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body>
@php $u = auth()->user(); @endphp
<div class="shell">
  <aside class="side">
    <div class="brand"><span class="logo"><x-icon name="check"/></span> {{ config('app.name') }}</div>
    <nav class="nav">
      <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'on' : '' }}"><x-icon name="home"/> Home</a>
      <a href="{{ route('my-work') }}" class="{{ request()->routeIs('my-work') ? 'on' : '' }}"><x-icon name="task"/> My Work</a>
      <a href="{{ route('projects.index') }}" class="{{ request()->routeIs('projects.index') ? 'on' : '' }}"><x-icon name="folder"/> Projects</a>
      <a href="{{ route('calendar') }}" class="{{ request()->routeIs('calendar') ? 'on' : '' }}"><x-icon name="calendar"/> Calendar</a>
      @unless($u->isClient())<a href="{{ route('timesheets') }}" class="{{ request()->routeIs('timesheets') ? 'on' : '' }}"><x-icon name="clock"/> Timesheets</a>@endunless
      <a href="{{ route('notifications') }}" class="{{ request()->routeIs('notifications') ? 'on' : '' }}"><x-icon name="bell"/> Notifications @if($unreadCount)<span class="badge-n">{{ $unreadCount }}</span>@endif</a>
      @unless($u->isClient())<a href="{{ route('crm.dashboard') }}" class="{{ request()->routeIs('crm.*') ? 'on' : '' }}"><x-icon name="briefcase"/> CRM</a>@endunless
      @if(in_array($u->role, ['admin','manager']))<a href="{{ route('reports') }}" class="{{ request()->routeIs('reports') ? 'on' : '' }}"><x-icon name="chart"/> Reports</a>@endif
      @if($u->isAdmin())<a href="{{ route('users.index') }}" class="{{ request()->routeIs('users.*') ? 'on' : '' }}"><x-icon name="users"/> People</a>@endif
      @if($navProjects->count())<div class="sec">Active projects</div>
      @foreach($navProjects as $np)<a href="{{ route('projects.show', $np) }}" class="{{ request()->route('project')?->id === $np->id ? 'on' : '' }}"><span class="dot" style="background:{{ $np->color }}"></span> {{ \Illuminate\Support\Str::limit($np->name, 22) }}</a>@endforeach
      @endif
    </nav>
  </aside>
  <div class="main">
    <header class="top">
      <button class="btn ghost menu-btn" type="button"><x-icon name="menu"/></button>
      <form class="search" action="{{ route('search') }}"><input type="search" name="q" placeholder="Search tasks, bugs, projects…" value="{{ request('q') }}"></form>
      <div class="grow"></div>
      @if($runningTimer)
        <div class="timer-pill"><x-icon name="clock"/> <span data-timer-start="{{ $runningTimer->started_at->toIso8601String() }}">0:00:00</span>
          <span class="sm">{{ $runningTimer->project->name }}</span>
          <form method="POST" action="{{ route('timer.stop') }}">@csrf<button class="btn sm primary">Stop</button></form>
          <form method="POST" action="{{ route('timer.discard') }}" data-confirm-submit="Discard this timer?">@csrf<button class="btn sm">Discard</button></form></div>
      @endif
      <div class="dd"><button class="btn ghost" data-dd type="button"><x-avatar :user="$u"/> {{ $u->name }}</button>
        <div class="dd-m"><a href="{{ route('profile') }}">Profile</a><div class="sm muted" style="padding:4px 10px">{{ $u->role_label }}</div>
          <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit"><x-icon name="logout"/> Sign out</button></form></div></div>
    </header>
    <main class="content">
      @if(session('success'))<div class="flash ok">{{ session('success') }}</div>@endif
      @if(session('error'))<div class="flash bad">{{ session('error') }}</div>@endif
      @if($errors->any())<div class="flash bad">@foreach($errors->all() as $er)<div>{{ $er }}</div>@endforeach</div>@endif
      @yield('content')
    </main>
  </div>
</div>
<nav class="bottom-nav">
  <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'on' : '' }}"><x-icon name="home"/>Home</a>
  <a href="{{ route('my-work') }}" class="{{ request()->routeIs('my-work') ? 'on' : '' }}"><x-icon name="task"/>My Work</a>
  <a href="{{ route('projects.index') }}" class="{{ request()->routeIs('projects.*') ? 'on' : '' }}"><x-icon name="folder"/>Projects</a>
  @unless($u->isClient())<a href="{{ route('crm.dashboard') }}" class="{{ request()->routeIs('crm.*') ? 'on' : '' }}"><x-icon name="briefcase"/>CRM</a>@endunless
  <a href="{{ route('notifications') }}" class="{{ request()->routeIs('notifications') ? 'on' : '' }}"><x-icon name="bell"/>Alerts @if($unreadCount)<i class="dot-n"></i>@endif</a>
</nav>
<script src="{{ asset('js/app.js') }}"></script>
@stack('scripts')
</body></html>
