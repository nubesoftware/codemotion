<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Analysis;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalysisController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Analysis::with('user:id,user_key');

        if ($request->status) {
            $query->where('status', $request->status);
        }
        if ($request->risk_level) {
            $query->where('risk_level', $request->risk_level);
        }
        if ($request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        $analyses = $query->orderByDesc('created_at')
            ->paginate($request->per_page ?? 20);

        return response()->json($analyses);
    }

    public function show(int $id): JsonResponse
    {
        $analysis = Analysis::with(['analysisMessages', 'reports'])->findOrFail($id);

        return response()->json($analysis);
    }
}
