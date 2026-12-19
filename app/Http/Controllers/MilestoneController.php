<?php

namespace App\Http\Controllers;

use App\Models\Milestone;
use App\Models\Project;
use Illuminate\Http\Request;

class MilestoneController extends Controller
{
    private function rules(): array
    {
        return [
            'name' => 'required|string|max:150', 'description' => 'nullable|string|max:3000',
            'start_date' => 'nullable|date', 'end_date' => 'nullable|date|after_or_equal:start_date',
            'flag' => 'required|in:internal,external', 'owner_id' => 'nullable|integer',
        ];
    }

    public function index(Project $project)
    {
        $milestones = $project->milestones()->with(['owner', 'taskLists.tasks.status'])
            ->when($this->me()->isClient(), fn ($q) => $q->where('flag', 'external'))->get();
        $members = $project->members()->where('project_user.role', '!=', 'client')->get();

        return view('milestones.index', compact('project', 'milestones', 'members'));
    }

    public function store(Request $request, Project $project)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $d = $request->validate($this->rules());
        $d['owner_id'] = $project->members()->where('users.id', $d['owner_id'] ?? 0)->value('users.id');
        $project->milestones()->create($d);

        return back()->with('success', 'Milestone added.');
    }

    public function update(Request $request, Project $project, Milestone $milestone)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $d = $request->validate($this->rules());
        $d['owner_id'] = $project->members()->where('users.id', $d['owner_id'] ?? 0)->value('users.id');
        $milestone->update($d);

        return back()->with('success', 'Milestone updated.');
    }

    public function toggle(Project $project, Milestone $milestone)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $milestone->update(['completed_at' => $milestone->completed_at ? null : now()]);

        return back();
    }

    public function destroy(Project $project, Milestone $milestone)
    {
        $this->requireManage($project);
        $milestone->delete();

        return back()->with('success', 'Milestone deleted.');
    }
}
