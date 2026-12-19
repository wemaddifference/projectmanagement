<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Notifications\ProjectNotification;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function index(Project $project)
    {
        $this->requireStaff();
        $project->load('members');
        $available = User::where('portal_id', $project->portal_id)->where('active', true)
            ->whereNotIn('id', $project->members->pluck('id'))->orderBy('name')->get();
        $canManage = $project->canManage($this->me());

        return view('projects.members', compact('project', 'available', 'canManage'));
    }

    public function store(Request $request, Project $project)
    {
        $this->requireManage($project);
        $d = $request->validate(['user_id' => 'required|integer', 'role' => 'required|in:manager,member,client']);
        $user = User::where('portal_id', $project->portal_id)->findOrFail($d['user_id']);
        $role = $user->isClient() ? 'client' : ($d['role'] === 'client' ? 'member' : $d['role']);
        $project->members()->syncWithoutDetaching([$user->id => ['role' => $role]]);
        ProjectNotification::send([$user], $this->me(), "{$this->me()->name} added you to {$project->name}", route('projects.show', $project), 'folder');

        return back()->with('success', "{$user->name} added.");
    }

    public function update(Request $request, Project $project, int $member)
    {
        $this->requireManage($project);
        $d = $request->validate(['role' => 'required|in:manager,member,client']);
        $user = $project->members()->where('users.id', $member)->firstOrFail();
        if ($user->isClient()) {
            $d['role'] = 'client';
        } elseif ($d['role'] === 'client') {
            $d['role'] = 'member';
        }
        if ($d['role'] !== 'manager' && $this->lastManager($project, $member)) {
            return back()->with('error', 'A project needs at least one manager.');
        }
        $project->members()->updateExistingPivot($member, ['role' => $d['role']]);

        return back()->with('success', 'Role updated.');
    }

    public function destroy(Project $project, int $member)
    {
        $this->requireManage($project);
        if ($this->lastManager($project, $member)) {
            return back()->with('error', 'A project needs at least one manager.');
        }
        $project->members()->detach($member);
        \DB::table('task_user')->whereIn('task_id', $project->tasks()->pluck('id'))->where('user_id', $member)->delete();

        return back()->with('success', 'Member removed.');
    }

    private function lastManager(Project $project, int $userId): bool
    {
        $managers = $project->members()->wherePivot('role', 'manager')->pluck('users.id');

        return $managers->count() === 1 && $managers->first() === $userId;
    }
}
