<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = AuditLog::with('adminUser:id,name');

        if ($request->action) {
            $query->where('action', $request->action);
        }

        return response()->json(
            $query->orderByDesc('created_at')->paginate($request->per_page ?? 50)
        );
    }
}
