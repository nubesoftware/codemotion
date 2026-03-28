<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $admin = AdminUser::where('email', $request->email)->first();

        if (!$admin || !Hash::check($request->password, $admin->password)) {
            return response()->json(['message' => 'Credenziali non valide'], 401);
        }

        $plainToken = Str::random(64);
        $admin->update([
            'api_token' => hash('sha256', $plainToken),
            'last_login_at' => now(),
        ]);

        return response()->json([
            'token' => $plainToken,
            'admin' => [
                'id' => $admin->id,
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => $admin->role,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $admin = $request->admin_user;
        $admin->update(['api_token' => null]);

        return response()->json(['message' => 'Logout effettuato']);
    }

    public function me(Request $request): JsonResponse
    {
        $admin = $request->admin_user;

        return response()->json([
            'id' => $admin->id,
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => $admin->role,
        ]);
    }
}
