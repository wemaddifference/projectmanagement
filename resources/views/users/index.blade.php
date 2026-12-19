@extends('layouts.app')
@section('title','People')
@section('content')
<div class="page-h"><h1>People</h1><button class="btn primary" data-modal="user-modal" data-action="{{ route('users.store') }}" data-method="POST" data-title="Add user"><x-icon name="plus"/> Add user</button></div>
<div class="card flush"><table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Job title</th><th class="right">Rate</th><th>Status</th><th></th></tr></thead><tbody>
@foreach($users as $u)<tr><td><div class="flex"><x-avatar :user="$u"/>{{ $u->name }}</div></td><td>{{ $u->email }}</td><td>{{ $u->role_label }}</td><td>{{ $u->job_title }}</td><td class="right">{{ number_format($u->hourly_rate,2) }}</td><td><span class="badge {{ $u->active ? 'ok' : 'bad' }}">{{ $u->active ? 'Active' : 'Inactive' }}</span></td>
  <td class="right"><button class="btn sm" data-modal="user-modal" data-action="{{ route('users.update', $u) }}" data-method="PUT" data-title="Edit user" @if($u->id !== auth()->id()) data-delete="{{ route('users.destroy', $u) }}" @endif data-fill="{{ json_encode(['name'=>$u->name,'email'=>$u->email,'role'=>$u->role,'job_title'=>$u->job_title,'hourly_rate'=>$u->hourly_rate,'weekly_capacity'=>$u->weekly_capacity,'active'=>$u->active]) }}">Edit</button></td></tr>@endforeach</tbody></table></div>
<x-modal id="user-modal" title="User" :action="route('users.store')" delete>
  <div class="row2"><div class="f"><label>Name *</label><input name="name" required></div><div class="f"><label>Email *</label><input type="email" name="email" required></div></div>
  <div class="row2"><div class="f"><label>Password (leave blank to keep)</label><input type="password" name="password" autocomplete="new-password"></div><div class="f"><label>Role</label><select name="role">@foreach(\App\Models\User::ROLES as $k=>$l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div></div>
  <div class="row3"><div class="f"><label>Job title</label><input name="job_title"></div><div class="f"><label>Hourly rate</label><input type="number" step="0.01" name="hourly_rate" value="0"></div><div class="f"><label>Weekly hrs</label><input type="number" name="weekly_capacity" value="40"></div></div>
  <label style="display:flex;gap:6px;align-items:center;font-weight:500"><input type="checkbox" name="active" value="1" checked> Active</label></x-modal>
@endsection
