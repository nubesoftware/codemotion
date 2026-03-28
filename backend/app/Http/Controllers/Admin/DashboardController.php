<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Analysis;
use App\Models\Specialist;
use App\Models\Consultation;
use App\Services\EncryptionService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(
        private EncryptionService $encryption,
    ) {}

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
        $topSpecialists = Specialist::where('total_consultations', '>', 0)
            ->orderByDesc('avg_rating')
            ->limit(5)
            ->get()
            ->map(fn (Specialist $s) => [
                'id' => $s->id,
                'name' => $this->encryption->decrypt($s->name_encrypted),
                'rating' => round($s->avg_rating, 1),
                'consultations' => $s->total_consultations,
                'response_rate' => round($s->response_rate),
            ]);

        return response()->json([
            // Users
            'total_users' => User::count(),
            'active_users_24h' => User::where('last_active_at', '>=', now()->subDay())->count(),
            'active_users_7d' => User::where('last_active_at', '>=', now()->subDays(7))->count(),
            'blocked_users' => User::where('is_blocked', true)->count(),

            // Analyses
            'total_analyses' => Analysis::count(),
            'analyses_today' => Analysis::whereDate('created_at', today())->count(),
            'analyses_7d' => Analysis::where('created_at', '>=', now()->subDays(7))->count(),
            'avg_risk_score' => round(Analysis::where('status', 'completed')->avg('risk_score') ?? 0, 1),
            'risk_distribution' => [
                'none' => Analysis::where('risk_level', 'none')->count(),
                'low' => Analysis::where('risk_level', 'low')->count(),
                'medium' => Analysis::where('risk_level', 'medium')->count(),
                'high' => Analysis::where('risk_level', 'high')->count(),
                'critical' => Analysis::where('risk_level', 'critical')->count(),
            ],

            // Specialists
            'total_specialists' => Specialist::count(),
            'verified_specialists' => Specialist::where('is_verified', true)->count(),
            'available_specialists' => Specialist::where('is_available', true)->where('is_verified', true)->count(),

            // Consultations
            'total_consultations' => Consultation::count(),
            'active_consultations' => Consultation::whereIn('status', ['pending', 'active'])->count(),
            'avg_specialist_rating' => round(Consultation::whereNotNull('rating')->avg('rating') ?? 0, 1),
            'consultation_conversion' => User::count() > 0
                ? round((Consultation::distinct('user_id')->count('user_id') / User::count()) * 100, 1)
                : 0,

            // Top specialists
            'top_specialists' => $topSpecialists,
        ]);
    }
}
