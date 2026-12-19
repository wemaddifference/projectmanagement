@extends('layouts.app')
@section('title','Profile')
@section('content')
<div class="page-h"><h1>My profile</h1></div>
<form method="POST" action="{{ route('profile.update') }}" class="card" style="max-width:640px">@csrf @method('PUT')<div class="bd">
  <div class="row2"><div class="f"><label>Name</label><input name="name" value="{{ old('name', $user->name) }}" required></div><div class="f"><label>Email</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required></div></div>
  <div class="row2"><div class="f"><label>Job title</label><input name="job_title" value="{{ old('job_title', $user->job_title) }}"></div><div class="f"><label>Phone</label><input name="phone" value="{{ old('phone', $user->phone) }}"></div></div>
  <hr style="border:0;border-top:1px solid var(--line);margin:16px 0"><div class="muted sm mb">Change password (optional)</div>
  <div class="f"><label>Current password</label><input type="password" name="current_password"></div>
  <div class="row2"><div class="f"><label>New password</label><input type="password" name="password"></div><div class="f"><label>Confirm</label><input type="password" name="password_confirmation"></div></div>
  <button class="btn primary">Save profile</button></div></form>
@endsection
