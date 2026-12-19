<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private function guard(): void
    {
        abort_unless($this->me()->isAdmin(), 403);
    }

    public function index()
    {
        $this->guard();
        $users = User::where('portal_id', $this->me()->portal_id)->orderBy('name')->get();

        return view('users.index', compact('users'));
    }

    public function store(Request $request)
    {
        $this->guard();
        $d = $request->validate([
            'name' => 'required|string|max:100', 'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8', 'role' => 'required|in:'.implode(',', array_keys(User::ROLES)),
            'job_title' => 'nullable|string|max:100', 'hourly_rate' => 'nullable|numeric|min:0', 'weekly_capacity' => 'nullable|integer|min:0|max:168',
        ]);
        $d['portal_id'] = $this->me()->portal_id;
        $d['active'] = true;
        $d['hourly_rate'] = $d['hourly_rate'] ?? 0;
        $d['weekly_capacity'] = $d['weekly_capacity'] ?? 40;
        $d['color'] = collect(['#4f7cff', '#7c5cff', '#16a34a', '#f59e0b', '#ef4444', '#0ea5e9', '#ec4899'])->random();
        User::create($d);

        return back()->with('success', 'User created.');
    }

    public function update(Request $request, User $user)
    {
        $this->guard();
        abort_unless($user->portal_id === $this->me()->portal_id, 404);
        $d = $request->validate([
            'name' => 'required|string|max:100', 'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:8', 'role' => 'required|in:'.implode(',', array_keys(User::ROLES)),
            'job_title' => 'nullable|string|max:100', 'hourly_rate' => 'nullable|numeric|min:0', 'weekly_capacity' => 'nullable|integer|min:0|max:168',
        ]);
        if (empty($d['password'])) {
            unset($d['password']);
        }
        $d['active'] = $request->boolean('active');
        if ($user->id === $this->me()->id) {
            $d['role'] = 'admin';
            $d['active'] = true;
        }
        $d['hourly_rate'] = $d['hourly_rate'] ?? 0;
        $d['weekly_capacity'] = $d['weekly_capacity'] ?? 40;
        $user->update($d);

        return back()->with('success', 'User updated.');
    }

    public function destroy(User $user)
    {
        $this->guard();
        abort_unless($user->portal_id === $this->me()->portal_id, 404);
        if ($user->id === $this->me()->id) {
            return back()->with('error', 'You cannot delete yourself.');
        }
        $user->delete();

        return back()->with('success', 'User deleted.');
    }
}
