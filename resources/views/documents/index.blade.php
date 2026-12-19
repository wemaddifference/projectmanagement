@extends('layouts.project')
@section('actions')@if($project->canContribute(auth()->user()))<button class="btn" data-modal="fld-modal"><x-icon name="folder"/> New folder</button><button class="btn primary" data-modal="up-modal"><x-icon name="plus"/> Upload</button>@endif @endsection
@section('body')
<div class="muted mb"><a href="{{ route('projects.documents.index', $project) }}">Documents</a>@if($folder) @foreach($folder->breadcrumb() as $f) / <a href="{{ route('projects.documents.index', [$project, 'folder'=>$f->id]) }}">{{ $f->name }}</a>@endforeach @endif</div>
<div class="card flush"><table><thead><tr><th>Name</th><th>Version</th><th>Size</th><th>Uploaded by</th><th>Updated</th></tr></thead><tbody>
@foreach($folders as $f)<tr><td><x-icon name="folder"/> <a href="{{ route('projects.documents.index', [$project, 'folder'=>$f->id]) }}"><b>{{ $f->name }}</b></a></td><td colspan="3"></td><td class="right">@if($project->canManage(auth()->user()))<form method="POST" action="{{ route('projects.folders.destroy', [$project, $f]) }}" data-confirm-submit="Delete folder? Documents inside move to root.">@csrf @method('DELETE')<button class="btn ghost sm">✕</button></form>@endif</td></tr>@endforeach
@foreach($documents as $d)<tr><td><x-icon name="file"/> <a href="{{ route('projects.documents.show', [$project, $d]) }}"><b>{{ $d->name }}</b></a></td><td>v{{ $d->version }}</td><td>{{ $d->latestVersion ? number_format($d->latestVersion->size/1024, 1).' KB' : '' }}</td><td>{{ $d->user?->name }}</td><td>{{ $d->updated_at->diffForHumans() }}</td></tr>@endforeach
@if($folders->isEmpty() && $documents->isEmpty())<tr><td colspan="5" class="empty">Nothing here yet.</td></tr>@endif</tbody></table></div>
@if($project->canContribute(auth()->user()))
<x-modal id="up-modal" title="Upload document" :action="route('projects.documents.store', $project)" files submit="Upload"><div class="f"><label>File</label><input type="file" name="file" required></div><div class="f"><label>Name (optional)</label><input name="name"></div><div class="f"><label>Description</label><input name="description"></div>
  <div class="f"><label>Folder</label><select name="folder_id"><option value="">Root</option>@foreach($allFolders as $f)<option value="{{ $f->id }}" @selected($folder?->id===$f->id)>{{ $f->name }}</option>@endforeach</select></div></x-modal>
<x-modal id="fld-modal" title="New folder" :action="route('projects.folders.store', $project)"><div class="f"><label>Name</label><input name="name" required></div><input type="hidden" name="parent_id" value="{{ $folder?->id }}"></x-modal>@endif
@endsection
