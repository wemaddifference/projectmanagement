<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Bug;
use App\Models\Project;
use App\Notifications\ProjectNotification;
use Illuminate\Http\Request;

class BugController extends Controller
{
    private function rules(): array
    {
        return [
            'title' => 'required|string|max:250', 'description' => 'nullable|string|max:10000',
            'severity' => 'required|in:'.implode(',', array_keys(Bug::SEVERITIES)),
            'status' => 'nullable|in:'.implode(',', array_keys(Bug::STATUSES)),
            'classification' => 'nullable|in:'.implode(',', array_keys(Bug::CLASSIFICATIONS)),
            'reproducible' => 'nullable|in:'.implode(',', array_keys(Bug::REPRODUCIBLE)),
            'module' => 'nullable|string|max:100', 'due_date' => 'nullable|date',
            'assignee_id' => 'nullable|integer', 'milestone_id' => 'nullable|integer',
        ];
    }

    private function clean(Project $project, array $d): array
    {
        $d['assignee_id'] = $project->members()->where('project_user.role', '!=', 'client')->where('users.id', $d['assignee_id'] ?? 0)->value('users.id');
        $d['milestone_id'] = $project->milestones()->where('id', $d['milestone_id'] ?? 0)->value('id');
        foreach (['status' => 'open', 'classification' => 'other', 'reproducible' => 'always'] as $k => $def) {
            $d[$k] = $d[$k] ?? $def;
        }

        return $d;
    }

    public function index(Request $request, Project $project)
    {
        $this->requireStaff();
        $q = $project->bugs()->with(['assignee', 'reporter', 'milestone']);
        foreach (['status', 'severity', 'assignee_id'] as $f) {
            if ($request->filled($f)) {
                $q->where($f, $request->query($f));
            }
        }
        if ($request->boolean('open')) {
            $q->where('status', '!=', 'closed');
        }
        if ($request->filled('q')) {
            $q->where('title', 'like', '%'.$request->query('q').'%');
        }
        $bugs = $q->orderByRaw("case severity when 'show_stopper' then 0 when 'critical' then 1 when 'major' then 2 when 'minor' then 3 else 4 end")->latest()->get();
        $members = $project->members()->where('project_user.role', '!=', 'client')->get();
        $milestones = $project->milestones()->get();

        return view('bugs.index', compact('project', 'bugs', 'members', 'milestones'));
    }

    public function store(Request $request, Project $project)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $d = $this->clean($project, $request->validate($this->rules()));
        $bug = new Bug($d);
        $bug->project_id = $project->id;
        $bug->reporter_id = $this->me()->id;
        $bug->number = $project->nextNumber('bug_seq');
        $bug->save();
        Activity::record($project, $this->me(), $bug, 'created', "reported bug {$bug->key_label} {$bug->title}", route('projects.bugs.show', [$project, $bug]));
        if ($bug->assignee) {
            ProjectNotification::send([$bug->assignee], $this->me(), "{$this->me()->name} assigned you bug {$bug->key_label}", route('projects.bugs.show', [$project, $bug]), 'bug');
        }

        return back()->with('success', "Bug {$bug->key_label} reported.");
    }

    public function show(Project $project, Bug $bug)
    {
        $this->requireStaff();
        $bug->load(['assignee', 'reporter', 'milestone', 'comments.user', 'attachments.user', 'timeLogs.user']);
        $members = $project->members()->where('project_user.role', '!=', 'client')->get();
        $milestones = $project->milestones()->get();

        return view('bugs.show', compact('project', 'bug', 'members', 'milestones'));
    }

    public function update(Request $request, Project $project, Bug $bug)
    {
        $this->requireContribute($project);
        $this->requireStaff();
        $d = $this->clean($project, $request->validate($this->rules()));
        $prevAssignee = $bug->assignee_id;
        $d['closed_at'] = $d['status'] === 'closed' ? ($bug->closed_at ?? now()) : null;
        $bug->update($d);
        if ($bug->assignee_id && $bug->assignee_id !== $prevAssignee) {
            ProjectNotification::send([$bug->assignee], $this->me(), "{$this->me()->name} assigned you bug {$bug->key_label}", route('projects.bugs.show', [$project, $bug]), 'bug');
        }

        return back()->with('success', 'Bug updated.');
    }

    public function destroy(Project $project, Bug $bug)
    {
        $this->requireManage($project);
        $bug->delete();

        return redirect()->route('projects.bugs.index', $project)->with('success', 'Bug deleted.');
    }
}
