<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\TaskStatus;
use Illuminate\Http\Request;

class StatusController extends Controller
{
    public function store(Request $request, Project $project)
    {
        $this->requireManage($project);
        $d = $request->validate(['name' => 'required|string|max:40', 'color' => 'nullable|string|max:9', 'is_closed' => 'nullable|boolean']);
        $project->statuses()->create([
            'name' => $d['name'], 'color' => $d['color'] ?? '#94a3b8', 'is_closed' => $request->boolean('is_closed'),
            'position' => (int) $project->statuses()->max('position') + 1,
        ]);

        return back()->with('success', 'Status added.');
    }

    public function update(Request $request, Project $project, TaskStatus $status)
    {
        $this->requireManage($project);
        $d = $request->validate(['name' => 'required|string|max:40', 'color' => 'nullable|string|max:9', 'is_closed' => 'nullable|boolean']);
        $closed = $request->boolean('is_closed');
        if (! $closed && $status->is_closed && $project->statuses()->where('is_closed', true)->count() === 1) {
            return back()->with('error', 'At least one status must mark tasks as closed.');
        }
        $status->update(['name' => $d['name'], 'color' => $d['color'] ?? $status->color, 'is_closed' => $closed]);

        return back()->with('success', 'Status updated.');
    }

    public function reorder(Request $request, Project $project)
    {
        $this->requireManage($project);
        $ids = $request->validate(['order' => 'required|array'])['order'];
        foreach (array_values($ids) as $i => $id) {
            $project->statuses()->where('id', $id)->update(['position' => $i]);
        }

        return response()->json(['ok' => true]);
    }

    public function destroy(Project $project, TaskStatus $status)
    {
        $this->requireManage($project);
        if ($project->statuses()->count() <= 2) {
            return back()->with('error', 'A project needs at least two statuses.');
        }
        if ($status->is_closed && $project->statuses()->where('is_closed', true)->count() === 1) {
            return back()->with('error', 'At least one status must mark tasks as closed.');
        }
        $fallback = $project->statuses()->where('id', '!=', $status->id)->where('is_closed', $status->is_closed)->first()
            ?? $project->statuses()->where('id', '!=', $status->id)->first();
        $project->tasks()->where('status_id', $status->id)->update(['status_id' => $fallback->id]);
        $status->delete();

        return back()->with('success', 'Status removed; tasks moved to '.$fallback->name.'.');
    }
}
