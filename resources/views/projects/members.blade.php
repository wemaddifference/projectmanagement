@extends('layouts.project')
@section('actions')@if($canManage)<button class="btn primary" data-modal="add-member"><x-icon name="plus"/> Add people</button>@endif @endsection
@section('body')
<div class="card flush"><table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Project role</th><th></th></tr></thead><tbody>
@foreach($project->members as $m)<tr><td><div class="flex"><x-avatar :user="$m"/>{{ $m->name }}</div></td><td>{{ $m->email }}</td><td class="muted">{{ $m->role_label }}</td>
  <td>@if($canManage)<form method="POST" action="{{ route('projects.members.update', [$project, $m->id]) }}">@csrf @method('PUT')<select name="role" class="mini" data-autosubmit>@foreach(['manager','member','client'] as $r)<option value="{{ $r }}" @selected($m->pivot->role===$r)>{{ ucfirst($r) }}</option>@endforeach</select></form>@else{{ ucfirst($m->pivot->role) }}@endif</td>
  <td class="right">@if($canManage)<form method="POST" action="{{ route('projects.members.destroy', [$project, $m->id]) }}" data-confirm-submit="Remove {{ $m->name }}?">@csrf @method('DELETE')<button class="btn danger sm">Remove</button></form>@endif</td></tr>@endforeach</tbody></table></div>
@if($canManage)<x-modal id="add-member" title="Add person" :action="route('projects.members.store', $project)" submit="Add">
  <div class="f"><label>Person</label><select name="user_id" required>@foreach($available as $a)<option value="{{ $a->id }}">{{ $a->name }} ({{ $a->role_label }})</option>@endforeach</select></div>
  <div class="f"><label>Project role</label><select name="role"><option value="member">Member</option><option value="manager">Manager</option><option value="client">Client (limited view)</option></select></div></x-modal>@endif
@endsection
