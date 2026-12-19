@extends('layouts.guest')
@section('content')
<form method="POST" action="{{ route('login') }}">@csrf
  @if($errors->any())<div class="flash bad">{{ $errors->first() }}</div>@endif
  <div class="f"><label>Email</label><input type="email" name="email" value="{{ old('email') }}" required autofocus></div>
  <div class="f"><label>Password</label><input type="password" name="password" required></div>
  <div class="f"><label style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="remember"> Remember me</label></div>
  <button class="btn primary" style="width:100%;justify-content:center">Sign in</button>
  <p class="muted sm mt">New here? <a href="{{ route('register') }}">Create a portal</a></p>
  <div class="sm muted mt" style="background:#f4f6fb;padding:10px;border-radius:8px">Demo: <b>admin@example.com</b> / <b>password</b><br>(also priya@, sam@, client@example.com)</div>
</form>
@endsection
