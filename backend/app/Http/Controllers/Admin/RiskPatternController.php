<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\RiskPattern;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RiskPatternController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = RiskPattern::query();

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('label', 'like', "%{$search}%")
                  ->orWhere('pattern_id', 'like', "%{$search}%");
            });
        }

        return response()->json(
            $query->orderBy('category')->orderBy('pattern_id')->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate($this->validationRules());

        $pattern = RiskPattern::create($request->only($this->fillableFields()));

        AuditLog::create([
            'admin_user_id' => $request->admin_user->id,
            'action'        => 'pattern.created',
            'entity_type'   => 'RiskPattern',
            'entity_id'     => $pattern->id,
            'details'       => [
                'pattern_id' => $pattern->pattern_id,
                'category'   => $pattern->category,
            ],
            'ip_address' => $request->ip(),
        ]);

        return response()->json($pattern, 201);
    }

    public function show(int $id): JsonResponse
    {
        return response()->json(RiskPattern::findOrFail($id));
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $pattern = RiskPattern::findOrFail($id);

        $request->validate($this->validationRules($id));

        $pattern->update($request->only($this->fillableFields()));

        AuditLog::create([
            'admin_user_id' => $request->admin_user->id,
            'action'        => 'pattern.updated',
            'entity_type'   => 'RiskPattern',
            'entity_id'     => $pattern->id,
            'details'       => [
                'pattern_id' => $pattern->pattern_id,
                'category'   => $pattern->category,
            ],
            'ip_address' => $request->ip(),
        ]);

        return response()->json($pattern);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $pattern = RiskPattern::findOrFail($id);

        $patternId = $pattern->pattern_id;
        $category  = $pattern->category;

        $pattern->delete();

        AuditLog::create([
            'admin_user_id' => $request->admin_user->id,
            'action'        => 'pattern.deleted',
            'entity_type'   => 'RiskPattern',
            'entity_id'     => $id,
            'details'       => [
                'pattern_id' => $patternId,
                'category'   => $category,
            ],
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['message' => 'Pattern eliminato']);
    }

    /**
     * Export all active patterns as JSON (same format as 02_patterns.json).
     */
    public function export(): JsonResponse
    {
        $patterns = RiskPattern::where('is_active', true)
            ->orderBy('pattern_id')
            ->get()
            ->map(fn (RiskPattern $p) => [
                'id'                       => $p->pattern_id,
                'category'                 => $p->category,
                'subcategory'              => $p->subcategory,
                'label'                    => $p->label,
                'description'              => $p->description ?? '',
                'intent_of_abuser'         => $p->intent_of_abuser ?? '',
                'victim_impact'            => $p->victim_impact ?? '',
                'examples_positive'        => $p->examples_positive ?? [],
                'examples_borderline'      => $p->examples_borderline ?? [],
                'examples_negative'        => $p->examples_negative ?? [],
                'linguistic_markers'       => $p->linguistic_markers ?? [],
                'behavioral_markers'       => $p->behavioral_markers ?? [],
                'conversation_markers'     => $p->conversation_markers ?? [],
                'severity_base'            => $p->severity_base,
                'requires_context'         => $p->requires_context,
                'requires_repetition'      => $p->requires_repetition,
                'requires_human_review'    => $p->requires_human_review,
                'handoff_recommended'      => $p->handoff_recommended,
                'emergency_trigger'        => $p->emergency_trigger,
                'boost_if_combined_with'   => $p->boost_if_combined_with ?? [],
                'suggested_response_modes' => $p->suggested_response_modes ?? [],
            ])
            ->values();

        return response()->json($patterns);
    }

    // ──────────────────────────────────────────────

    private function validationRules(?int $id = null): array
    {
        $uniqueRule = 'unique:risk_patterns,pattern_id' . ($id ? ",{$id}" : '');

        return [
            'pattern_id'               => "required|string|max:20|{$uniqueRule}",
            'category'                 => 'required|string|in:coercive_control,digital_stalking,economic,physical,psychological,sexual,immediacy',
            'subcategory'              => 'nullable|string|max:100',
            'label'                    => 'required|string|max:255',
            'description'              => 'nullable|string',
            'intent_of_abuser'         => 'nullable|string',
            'victim_impact'            => 'nullable|string',
            'severity_base'            => 'required|integer|min:1|max:7',
            'examples_positive'        => 'nullable|array',
            'examples_borderline'      => 'nullable|array',
            'examples_negative'        => 'nullable|array',
            'linguistic_markers'       => 'nullable|array',
            'behavioral_markers'       => 'nullable|array',
            'conversation_markers'     => 'nullable|array',
            'boost_if_combined_with'   => 'nullable|array',
            'suggested_response_modes' => 'nullable|array',
            'requires_context'         => 'boolean',
            'requires_repetition'      => 'boolean',
            'requires_human_review'    => 'boolean',
            'handoff_recommended'      => 'boolean',
            'emergency_trigger'        => 'boolean',
            'is_active'                => 'boolean',
        ];
    }

    private function fillableFields(): array
    {
        return [
            'pattern_id', 'category', 'subcategory', 'label',
            'description', 'intent_of_abuser', 'victim_impact',
            'examples_positive', 'examples_borderline', 'examples_negative',
            'linguistic_markers', 'behavioral_markers', 'conversation_markers',
            'severity_base',
            'requires_context', 'requires_repetition', 'requires_human_review',
            'handoff_recommended', 'emergency_trigger',
            'boost_if_combined_with', 'suggested_response_modes',
            'is_active',
        ];
    }
}
