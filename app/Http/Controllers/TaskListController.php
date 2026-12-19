<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\TaskList;
use Illuminate\Http\Request;

class TaskListController extends Controller
{
    private function data(Request $request, Project $project): array
    {
        $d = $request->validate([
            'name' => 'required|string|max:150', 'flag' => 'nullable|in:internal,external', 'milestone_id' => 'nullable|integer',
        ]);
        $d['flag'] = $d['flag'] ?? 'internal';
        $d['milestone_id'] = $project->milestones()->where('id', $d['milestone_id'] ?? 0)->value('id');

        return $d;
    }

    public function store(Request $request, Project $project)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $project->taskLists()->create($this->data($request, $project) + ['position' => (int) $project->taskLists()->max('position') + 1]);

        return back()->with('success', 'Task list added.');
    }

    public function update(Request $request, Project $project, TaskList $taskList)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $taskList->update($this->data($request, $project));

        return back()->with('success', 'Task list updated.');
    }

    public function destroy(Project $project, TaskList $taskList)
    {
        $this->requireManage($project);
        $taskList->tasks()->update(['task_list_id' => null]);
        $taskList->delete();

        return back()->with('success', 'Task list deleted.');
    }
}
