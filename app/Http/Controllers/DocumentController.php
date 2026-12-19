<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Document;
use App\Models\Folder;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function index(Request $request, Project $project)
    {
        $this->requireStaff();
        $folder = $request->filled('folder') ? $project->folders()->findOrFail($request->query('folder')) : null;
        $folders = $project->folders()->where('parent_id', $folder?->id)->orderBy('name')->get();
        $documents = $project->documents()->with(['latestVersion', 'user'])->where('folder_id', $folder?->id)->latest()->get();
        $allFolders = $project->folders()->orderBy('name')->get();

        return view('documents.index', compact('project', 'folder', 'folders', 'documents', 'allFolders'));
    }

    public function store(Request $request, Project $project)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $d = $request->validate([
            'file' => 'required|file|max:30720', 'name' => 'nullable|string|max:200',
            'description' => 'nullable|string|max:250', 'folder_id' => 'nullable|integer',
        ]);
        $file = $request->file('file');
        $doc = $project->documents()->create([
            'name' => ! empty($d['name']) ? $d['name'] : $file->getClientOriginalName(),
            'description' => $d['description'] ?? null,
            'folder_id' => ! empty($d['folder_id']) ? $project->folders()->where('id', $d['folder_id'])->value('id') : null,
            'user_id' => $this->me()->id, 'version' => 1,
        ]);
        $doc->versions()->create([
            'user_id' => $this->me()->id, 'version' => 1, 'file_name' => $file->getClientOriginalName(),
            'path' => $file->store('documents'), 'size' => $file->getSize(), 'mime' => $file->getClientMimeType(),
        ]);
        Activity::record($project, $this->me(), $doc, 'created', "uploaded document {$doc->name}", route('projects.documents.show', [$project, $doc]));

        return back()->with('success', 'Document uploaded.');
    }

    public function show(Project $project, Document $document)
    {
        $this->requireStaff();
        $document->load(['versions.user', 'user', 'folder']);

        return view('documents.show', compact('project', 'document'));
    }

    public function version(Request $request, Project $project, Document $document)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $d = $request->validate(['file' => 'required|file|max:30720', 'note' => 'nullable|string|max:250']);
        $file = $request->file('file');
        $n = $document->version + 1;
        $document->versions()->create([
            'user_id' => $this->me()->id, 'version' => $n, 'file_name' => $file->getClientOriginalName(),
            'path' => $file->store('documents'), 'size' => $file->getSize(), 'mime' => $file->getClientMimeType(), 'note' => $d['note'] ?? null,
        ]);
        $document->update(['version' => $n]);

        return back()->with('success', "Version {$n} uploaded.");
    }

    public function download(Project $project, Document $document, ?int $version = null)
    {
        $this->requireStaff();
        $v = $version ? $document->versions()->where('version', $version)->firstOrFail() : $document->versions()->firstOrFail();

        return Storage::download($v->path, $v->file_name);
    }

    public function destroy(Project $project, Document $document)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        foreach ($document->versions as $v) {
            Storage::delete($v->path);
        }
        $document->delete();

        return redirect()->route('projects.documents.index', $project)->with('success', 'Document deleted.');
    }

    public function storeFolder(Request $request, Project $project)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $d = $request->validate(['name' => 'required|string|max:100', 'parent_id' => 'nullable|integer']);
        $project->folders()->create([
            'name' => $d['name'],
            'parent_id' => ! empty($d['parent_id']) ? $project->folders()->where('id', $d['parent_id'])->value('id') : null,
        ]);

        return back()->with('success', 'Folder created.');
    }

    public function destroyFolder(Project $project, Folder $folder)
    {
        $this->requireManage($project);
        $folder->delete();

        return redirect()->route('projects.documents.index', $project)->with('success', 'Folder deleted.');
    }
}
