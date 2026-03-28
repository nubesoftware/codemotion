<?php

namespace App\Http\Middleware;

use App\Models\AdminUser;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if (!$token) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $admin = AdminUser::where('api_token', hash('sha256', $token))->first();
        if (!$admin) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        // Store admin in request for controllers
        $request->merge(['admin_user' => $admin]);

        return $next($request);
    }
}
