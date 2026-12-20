@extends('layouts.app')
@section('title','Pipeline stages')
@section('content')
<div class="page-h"><h1>Pipeline stages</h1></div>
@include('crm._nav')
<div class="card" style="max-width:760px"><div class="bd">
@foreach($stages as $s)<form method="POST" action="{{ route('crm.stages.update', $s) }}" class="flex" style="margin-bottom:8px">@csrf @method('PUT')
  <input name="name" value="{{ $s->name }}" required><input type="number" name="probability" value="{{ $s->probability }}" min="0" max="100" style="width:80px" title="Probability %">
  <select name="type" style="width:110px">@foreach(['open','won','lost'] as $t)<option value="{{ $t }}" @selected($s->type===$t)>{{ ucfirst($t) }}</option>@endforeach</select><span class="muted sm" style="width:60px">{{ $s->deals_count }} deals</span>
  <button class="btn sm">Save</button><button class="btn danger sm" formaction="{{ route('crm.stages.destroy', $s) }}" name="_method" value="DELETE" data-confirm="Remove stage? Its deals move to another stage.">✕</button></form>@endforeach
<form method="POST" action="{{ route('crm.stages.store') }}" class="flex" style="border-top:1px solid var(--line);padding-top:12px">@csrf<input name="name" placeholder="New stage" required><input type="number" name="probability" value="50" min="0" max="100" style="width:80px"><select name="type" style="width:110px"><option value="open">Open</option><option value="won">Won</option><option value="lost">Lost</option></select><button class="btn primary sm">Add</button></form>
<p class="muted sm" style="margin-bottom:0">Stages are in pipeline order. “Won” and “Lost” stages close the deal; probability drives the weighted forecast.</p></div></div>
@endsection
