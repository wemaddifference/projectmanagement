<?php

namespace App\Http\Controllers\Api;

use App\Http\Api\Serializer;
use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $d = $request->validate(['email' => 'required|email', 'password' => 'required|string', 'device_name' => 'nullable|string|max:80']);
        $user = User::where('email', $d['email'])->first();
        if (! $user || ! Hash::check($d['password'], $user->password) || $user->active === false) {
            return response()->json(['message' => 'The email or password is incorrect.'], 422);
        }

        return response()->json(['token' => ApiToken::issue($user, $d['device_name'] ?? 'mobile'), 'user' => Serializer::user($user)]);
    }

    public function logout(Request $request)
    {
        $request->attributes->get('api_token')?->delete();

        return response()->json(['ok' => true]);
    }

    public function profile()
    {
        return response()->json(['user' => Serializer::user($this->me())]);
    }
}
