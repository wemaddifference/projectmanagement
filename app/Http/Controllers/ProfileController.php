<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile', ['user' => $this->me()]);
    }

    public function update(Request $request)
    {
        $user = $this->me();
        $d = $request->validate([
            'name' => 'required|string|max:100', 'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user->id)],
            'job_title' => 'nullable|string|max:100', 'phone' => 'nullable|string|max:30',
            'current_password' => 'nullable|required_with:password|string', 'password' => 'nullable|string|min:8|confirmed',
        ]);
        if (! empty($d['password'])) {
            if (! Hash::check($d['current_password'], $user->password)) {
                return back()->withErrors(['current_password' => 'Current password is incorrect.']);
            }
            $user->password = $d['password'];
        }
        $user->fill(collect($d)->only(['name', 'email', 'job_title', 'phone'])->all())->save();

        return back()->with('success', 'Profile updated.');
    }
}
