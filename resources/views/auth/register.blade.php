@extends('layouts.guest')
@section('title','Create portal')
@section('content')
<form method="POST" action="{{ route('register') }}">@csrf
  @if($errors->any())<div class="flash bad">{{ $errors->first() }}</div>@endif
  <div class="f"><label>Company / portal name</label><input name="portal" value="{{ old('portal') }}" required></div>
  <div class="f"><label>Your name</label><input name="name" value="{{ old('name') }}" required></div>
  <div class="f"><label>Email</label><input type="email" name="email" value="{{ old('email') }}" required></div>
  <div class="row2"><div class="f"><label>Password</label><input type="password" name="password" required minlength="8"></div>
  <div class="f"><label>Confirm</label><input type="password" name="password_confirmation" required></div></div>
  <button class="btn primary" style="width:100%;justify-content:center">Create portal</button>
  <p class="muted sm mt">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
</form>
@endsection
