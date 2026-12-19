<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Project;
use App\Models\ProjectGroup;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectCloner;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $user = $this->me();
        $filter = $request->query('filter', 'active');
        $q = Project::visibleTo($user)->with(['owner', 'group', 'members'])->withCount('members');

        match ($filter) {
            'all' => $q->where('is_template', false),
            'archived' => $q->where('is_archived', true),
            'templates' => $q->where('is_template', true),
            'mine' => $q->where('owner_id', $user->id)->where('is_template', false),
            default => $q->where('is_template', false)->where('is_archived', false)->where('status', 'active'),
        };
        if ($request->filled('q')) {
            $q->where('name', 'like', '%'.$request->query('q').'%');
        }
        if ($request->filled('group')) {
            $q->where('project_group_id', $request->query('group'));
        }
        $projects = $q->orderBy('name')->get();
        foreach ($projects as $p) {
            $p->open_tasks = $p->tasks()->whereHas('status', fn ($s) => $s->where('is_closed', false))->count();
            $p->progress_cache = $p->progress;
        }
        $groups = ProjectGroup::where('portal_id', $user->portal_id)->get();
        $users = User::where('portal_id', $user->portal_id)->where('active', true)->where('role', '!=', 'client')->orderBy('name')->get();
        $templates = Project::visibleTo($user)->where('is_template', true)->get();

        return view('projects.index', compact('projects', 'groups', 'filter', 'users', 'templates'));
    }

    public function store(Request $request)
    {
        abort_unless($this->me()->canCreateProjects(), 403);
        $d = $request->validate([
            'name' => 'required|string|max:120',
            'key' => 'nullable|string|max:10|alpha_num',
            'description' => 'nullable|string|max:5000',
            'project_group_id' => 'nullable|integer',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'budget' => 'nullable|numeric|min:0',
            'hourly_rate' => 'nullable|numeric|min:0',
            'color' => 'nullable|string|max:9',
            'template_id' => 'nullable|integer',
            'members' => 'nullable|array',
        ]);
        $user = $this->me();
        $key = $this->uniqueKey($user->portal_id, $d['key'] ?? $d['name']);

        if (! empty($d['template_id'])) {
            $tpl = Project::visibleTo($user)->where('is_template', true)->findOrFail($d['template_id']);
            $project = app(ProjectCloner::class)->clone($tpl, $user, $d['name'], $key, isset($d['start_date']) ? Carbon::parse($d['start_date']) : null);
            $project->update(array_filter([
                'description' => $d['description'] ?? null, 'project_group_id' => $d['project_group_id'] ?? null,
                'budget' => $d['budget'] ?? null, 'hourly_rate' => $d['hourly_rate'] ?? null,
            ], fn ($v) => $v !== null));
        } else {
            $project = Project::create([
                'portal_id' => $user->portal_id, 'owner_id' => $user->id,
                'name' => $d['name'], 'key' => $key, 'description' => $d['description'] ?? null,
                'project_group_id' => ProjectGroup::where('portal_id', $user->portal_id)->where('id', $d['project_group_id'] ?? 0)->value('id'),
                'start_date' => $d['start_date'] ?? null, 'end_date' => $d['end_date'] ?? null,
                'budget' => $d['budget'] ?? null, 'hourly_rate' => $d['hourly_rate'] ?? 0,
                'color' => $d['color'] ?? '#4f7cff',
            ]);
            $project->members()->attach($user->id, ['role' => 'manager']);
            $project->createDefaultStatuses();
        }
        foreach (User::where('portal_id', $user->portal_id)->whereIn('id', $d['members'] ?? [])->get() as $m) {
            if ($m->id !== $user->id) {
                $project->members()->syncWithoutDetaching([$m->id => ['role' => $m->isClient() ? 'client' : 'member']]);
            }
        }
        Activity::record($project, $user, $project, 'created', "created project {$project->name}", route('projects.show', $project));

        return redirect()->route('projects.show', $project)->with('success', 'Project created.');
    }

    public function show(Project $project)
    {
        $user = $this->me();
        $project->load(['owner', 'members', 'group']);
        $client = $user->isClient();

        $taskBase = $project->tasks()->when($client, fn ($q) => $q->whereHas('list', fn ($l) => $l->where('flag', 'external')));
        $total = (clone $taskBase)->count();
        $closed = (clone $taskBase)->whereHas('status', fn ($q) => $q->where('is_closed', true))->count();
        $overdue = (clone $taskBase)->whereDate('due_date', '<', today())->whereHas('status', fn ($q) => $q->where('is_closed', false))->count();
        $byStatus = $project->statuses->map(fn ($s) => [
            'status' => $s, 'count' => (clone $taskBase)->where('status_id', $s->id)->count(),
        ]);
        $milestones = $project->milestones()->when($client, fn ($q) => $q->where('flag', 'external'))->get();
        $activities = $project->activities()->with('user')->latest()->limit(12)->get();
        $openBugs = $client ? 0 : $project->bugs()->where('status', '!=', 'closed')->count();
        $loggedMinutes = $client ? 0 : (int) $project->timeLogs()->sum('minutes');
        $budgetUsed = $client ? 0 : ($project->timeLogs()->where('billable', true)->sum('minutes') / 60 * $project->hourly_rate) + $project->expenses()->sum('amount');
        $canManage = $project->canManage($user);

        return view('projects.show', compact('project', 'total', 'closed', 'overdue', 'byStatus', 'milestones', 'activities', 'openBugs', 'loggedMinutes', 'budgetUsed', 'canManage'));
    }

    public function edit(Project $project)
    {
        $this->requireManage($project);
        $project->load('statuses');
        $groups = ProjectGroup::where('portal_id', $project->portal_id)->get();

        return view('projects.settings', compact('project', 'groups'));
    }

    public function update(Request $request, Project $project)
    {
        $this->requireManage($project);
        $d = $request->validate([
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:5000',
            'status' => 'required|in:'.implode(',', array_keys(Project::STATUSES)),
            'project_group_id' => 'nullable|integer',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'budget' => 'nullable|numeric|min:0',
            'hourly_rate' => 'nullable|numeric|min:0',
            'color' => 'nullable|string|max:9',
        ]);
        $d['project_group_id'] = ProjectGroup::where('portal_id', $project->portal_id)->where('id', $d['project_group_id'] ?? 0)->value('id');
        $d['hourly_rate'] = $d['hourly_rate'] ?? 0;
        $project->update($d);
        Activity::record($project, $this->me(), $project, 'updated', 'updated project settings', route('projects.show', $project));

        return back()->with('success', 'Project updated.');
    }

    public function destroy(Project $project)
    {
        $this->requireManage($project);
        $project->delete();

        return redirect()->route('projects.index')->with('success', 'Project deleted.');
    }

    public function archive(Project $project)
    {
        $this->requireManage($project);
        $project->update(['is_archived' => ! $project->is_archived]);

        return back()->with('success', $project->is_archived ? 'Project archived.' : 'Project restored.');
    }

    public function clone(Request $request, Project $project)
    {
        abort_unless($this->me()->canCreateProjects(), 403);
        $d = $request->validate([
            'name' => 'required|string|max:120', 'start_date' => 'nullable|date', 'keep_assignees' => 'nullable|boolean',
        ]);
        $user = $this->me();
        $new = app(ProjectCloner::class)->clone(
            $project, $user, $d['name'], $this->uniqueKey($user->portal_id, $d['name']),
            isset($d['start_date']) ? Carbon::parse($d['start_date']) : null, false, $request->boolean('keep_assignees')
        );

        return redirect()->route('projects.show', $new)->with('success', 'Project cloned.');
    }

    public function saveTemplate(Request $request, Project $project)
    {
        abort_unless($this->me()->canCreateProjects(), 403);
        $name = $request->validate(['name' => 'required|string|max:120'])['name'];
        $user = $this->me();
        app(ProjectCloner::class)->clone($project, $user, $name, $this->uniqueKey($user->portal_id, $name), null, true);

        return redirect()->route('projects.index', ['filter' => 'templates'])->with('success', 'Template saved.');
    }

    private function uniqueKey(int $portalId, string $source): string
    {
        $base = strtoupper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', Str::ascii($source)), 0, 4)) ?: 'PRJ';
        $key = $base;
        $i = 2;
        while (Project::withTrashed()->where('portal_id', $portalId)->where('key', $key)->exists()) {
            $key = Str::substr($base, 0, 8).$i++;
        }

        return $key;
    }
}
