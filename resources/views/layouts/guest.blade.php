<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', 'Sign in') · {{ config('app.name') }}</title><link rel="stylesheet" href="{{ asset('css/app.css') }}"></head>
<body><div class="login"><div class="box">
  <div class="flex mb" style="gap:10px"><span class="logo" style="width:34px;height:34px;border-radius:10px;background:linear-gradient(135deg,#4f7cff,#7c5cff);display:grid;place-items:center;color:#fff"><x-icon name="check"/></span><h1>{{ config('app.name') }}</h1></div>
  @yield('content')
</div></div></body></html>
