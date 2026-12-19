@extends('layouts.project')
@section('actions')<a class="btn" href="{{ route('projects.documents.download', [$project, $document]) }}"><x-icon name="download"/> Download latest</a>
@if($project->canContribute(auth()->user()))<button class="btn primary" data-modal="ver-modal">Upload new version</button><form method="POST" action="{{ route('projects.documents.destroy', [$project, $document]) }}" data-confirm-submit="Delete document and all versions?">@csrf @method('DELETE')<button class="btn danger">Delete</button></form>@endif @endsection
@section('body')
<div class="card mb"><div class="bd"><h2>{{ $document->name }}</h2><div class="muted">{{ $document->description }} · uploaded by {{ $document->user?->name }} · {{ $document->folder?->name ?? 'Root' }}</div></div></div>
<div class="card flush"><table><thead><tr><th>Version</th><th>File</th><th>Note</th><th>By</th><th>Date</th><th>Size</th><th></th></tr></thead><tbody>
@foreach($document->versions as $v)<tr><td><span class="badge info">v{{ $v->version }}</span></td><td>{{ $v->file_name }}</td><td class="muted">{{ $v->note }}</td><td>{{ $v->user?->name }}</td><td>{{ $v->created_at->format('M j, Y H:i') }}</td><td>{{ number_format($v->size/1024,1) }} KB</td><td><a class="btn sm" href="{{ route('projects.documents.download', [$project, $document, $v->version]) }}">Download</a></td></tr>@endforeach</tbody></table></div>
<x-modal id="ver-modal" title="Upload new version" :action="route('projects.documents.versions', [$project, $document])" files submit="Upload"><div class="f"><label>File</label><input type="file" name="file" required></div><div class="f"><label>What changed?</label><input name="note"></div></x-modal>
@endsection
