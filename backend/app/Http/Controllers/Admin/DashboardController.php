<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Analysis;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function trend(): JsonResponse
    {
        $days = 30;

        $trend = Analysis::where('created_at', '>=', now()->subDays($days))
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count, AVG(risk_score) as avg_score')
            ->groupByRaw('DATE(created_at)')
            ->orderBy('date')
            ->get();

        $riskTrend = Analysis::where('created_at', '>=', now()->subDays($days))
            ->where('status', 'completed')
            ->selectRaw('DATE(created_at) as date, risk_level, COUNT(*) as count')
            ->groupByRaw('DATE(created_at), risk_level')
            ->orderBy('date')
            ->get();

        return response()->json([
            'analyses_trend' => $trend,
            'risk_trend' => $riskTrend,
        ]);
    }

    public function stats(): JsonResponse
    {
        return response()->json([
            'total_users' => User::count(),
            'active_users_24h' => User::where('last_active_at', '>=', now()->subDay())->count(),
            'total_analyses' => Analysis::count(),
            'analyses_today' => Analysis::whereDate('created_at', today())->count(),
            'avg_risk_score' => round(Analysis::where('status', 'completed')->avg('risk_score') ?? 0, 1),
            'risk_distribution' => [
                'none' => Analysis::where('risk_level', 'none')->count(),
                'low' => Analysis::where('risk_level', 'low')->count(),
                'medium' => Analysis::where('risk_level', 'medium')->count(),
                'high' => Analysis::where('risk_level', 'high')->count(),
                'critical' => Analysis::where('risk_level', 'critical')->count(),
            ],
        ]);
    }
}
