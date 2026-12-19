@extends('layouts.app')
@section('title','Reports')
@section('content')
<div class="page-h"><h1>Portal reports</h1></div>
<div class="card mb"><div class="hd"><h2>Resource workload</h2></div><table><thead><tr><th>Person</th><th class="right">Open tasks</th><th class="right">Overdue</th><th class="right">Estimated hrs</th><th class="right">Logged this week</th><th>Capacity</th></tr></thead><tbody>
@foreach($workload as $w)@php $pct = $w['capacity'] ? min(100, round($w['logged']/$w['capacity']*100)) : 0; @endphp<tr><td><div class="flex"><x-avatar :user="$w['user']"/>{{ $w['user']->name }}</div></td><td class="right">{{ $w['open'] }}</td><td class="right" style="color:{{ $w['overdue'] ? 'var(--bad)' : 'inherit' }}">{{ $w['overdue'] }}</td><td class="right">{{ $w['estimated'] }}</td><td class="right">{{ $w['logged'] }}h / {{ $w['capacity'] }}h</td><td style="width:140px"><div class="prog"><i style="width:{{ $pct }}%"></i></div></td></tr>@endforeach</tbody></table></div>
<div class="card"><div class="hd"><h2>Projects</h2></div><table><thead><tr><th>Project</th><th>Status</th><th>Progress</th><th class="right">Open tasks</th><th class="right">Hours</th><th class="right">Expenses</th></tr></thead><tbody>
@foreach($summary as $s)<tr><td><a href="{{ route('projects.show', $s['project']) }}">{{ $s['project']->name }}</a></td><td>{{ $s['project']->status_label }}</td><td style="width:160px"><div class="prog"><i style="width:{{ $s['progress'] }}%"></i></div></td><td class="right">{{ $s['open'] }}</td><td class="right">{{ $s['hours'] }}</td><td class="right">{{ number_format($s['expenses']) }}</td></tr>@endforeach</tbody></table></div>
@endsection
