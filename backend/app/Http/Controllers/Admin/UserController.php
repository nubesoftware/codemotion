<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::withCount(['analyses', 'trustedContacts']);

        if ($request->search) {
            $query->where('user_key', 'like', $request->search . '%');
        }

        $users = $query->orderByDesc('last_active_at')
            ->paginate($request->per_page ?? 20);

        return response()->json($users);
    }

    public function show(int $id): JsonResponse
    {
        $user = User::withCount(['analyses', 'trustedContacts', 'reports'])
            ->findOrFail($id);

        $recentAnalyses = $user->analyses()
            ->orderByDesc('created_at')
            ->take(5)
            ->get(['id', 'status', 'risk_score', 'risk_level', 'message_count', 'created_at']);

        return response()->json([
            'user' => $user,
            'recent_analyses' => $recentAnalyses,
        ]);
    }

    public function block(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);
        $user->update(['is_blocked' => !$user->is_blocked]);

        AuditLog::create([
            'admin_user_id' => $request->admin_user->id,
            'action' => $user->is_blocked ? 'user.blocked' : 'user.unblocked',
            'entity_type' => 'User',
            'entity_id' => $user->id,
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'message' => $user->is_blocked ? 'Utente bloccato' : 'Utente sbloccato',
            'is_blocked' => $user->is_blocked,
        ]);
    }
}
