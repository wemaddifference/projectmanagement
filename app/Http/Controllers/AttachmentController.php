<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    public function store(Request $request)
    {
        $d = $request->validate(['type' => 'required|string', 'id' => 'required|integer', 'file' => 'required|file|max:20480']);
        [$model, $project] = CommentController::resolve($request, $d['type'], $d['id']);
        $this->assertVisibleToUser($model);
        $this->requireContribute($project);
        $this->requireStaff();

        $file = $request->file('file');
        $model->attachments()->create([
            'user_id' => $this->me()->id, 'name' => $file->getClientOriginalName(),
            'path' => $file->store('attachments'), 'size' => $file->getSize(), 'mime' => $file->getClientMimeType(),
        ]);

        return back()->with('success', 'File attached.');
    }

    public function download(Attachment $attachment)
    {
        $model = $attachment->attachable;
        abort_unless($model->project->canView($this->me()), 404);
        $this->assertVisibleToUser($model);

        return Storage::download($attachment->path, $attachment->name);
    }

    public function destroy(Attachment $attachment)
    {
        $model = $attachment->attachable;
        $project = $model->project;
        abort_unless($project->canView($this->me()), 404);
        abort_unless($attachment->user_id === $this->me()->id || $project->canManage($this->me()), 403);
        Storage::delete($attachment->path);
        $attachment->delete();

        return back();
    }
}
