<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Consultation;
use App\Models\Specialist;
use App\Services\AnonymizationService;
use App\Services\EncryptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SpecialistController extends Controller
{
    public function __construct(
        private EncryptionService $encryption,
        private AnonymizationService $anonymization,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = Specialist::query();

        if ($request->has('is_available')) {
            $query->where('is_available', $request->boolean('is_available'));
        }

        if ($request->has('is_verified')) {
            $query->where('is_verified', $request->boolean('is_verified'));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('specializations', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhere('bio', 'like', "%{$search}%");
            });
        }

        $specialists = $query->orderByDesc('created_at')->get();

        // Decrypt names for display
        $specialists->transform(function ($specialist) {
            $specialist->name = $specialist->name_encrypted
                ? $this->encryption->decrypt($specialist->name_encrypted) : 'N/D';
            $specialist->title = $specialist->title_encrypted
                ? $this->encryption->decrypt($specialist->title_encrypted) : 'N/D';
            $specialist->email = $specialist->email_encrypted
                ? $this->encryption->decrypt($specialist->email_encrypted) : null;
            unset($specialist->name_encrypted, $specialist->title_encrypted, $specialist->phone_encrypted, $specialist->email_encrypted);
            return $specialist;
        });

        return response()->json($specialists);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'title' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'specializations' => 'required|array|min:1',
            'specializations.*' => 'string',
            'bio' => 'nullable|string',
            'location' => 'nullable|string|max:255',
            'availability' => 'nullable|string|max:255',
            'max_active_cases' => 'nullable|integer|min:1|max:50',
        ]);

        $phone = preg_replace('/[^0-9+]/', '', trim($request->phone));
        $phone = ltrim($phone, '+');
        $phoneHash = $this->anonymization->generatePhoneHash($phone);

        // Check duplicate phone
        if (Specialist::where('phone_hash', $phoneHash)->exists()) {
            return response()->json(['message' => 'Specialista con questo numero gia\' registrato.'], 422);
        }

        $specialist = Specialist::create([
            'name_encrypted' => $this->encryption->encrypt($request->name),
            'title_encrypted' => $this->encryption->encrypt($request->title),
            'phone_hash' => $phoneHash,
            'phone_encrypted' => $this->encryption->encrypt($phone),
            'email_encrypted' => $request->email ? $this->encryption->encrypt($request->email) : null,
            'specializations' => $request->specializations,
            'bio' => $request->bio,
            'location' => $request->location,
            'availability' => $request->availability,
            'max_active_cases' => $request->max_active_cases ?? 5,
        ]);

        AuditLog::create([
            'admin_user_id' => $request->admin_user->id,
            'action' => 'specialist.created',
            'entity_type' => 'Specialist',
            'entity_id' => $specialist->id,
            'details' => ['phone_hash' => $phoneHash],
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'id' => $specialist->id,
            'name' => $request->name,
            'title' => $request->title,
            'specializations' => $specialist->specializations,
            'is_verified' => $specialist->is_verified,
            'message' => 'Specialista creato con successo.',
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $specialist = Specialist::findOrFail($id);

        $data = $specialist->toArray();
        $data['name'] = $this->encryption->decrypt($specialist->name_encrypted);
        $data['title'] = $this->encryption->decrypt($specialist->title_encrypted);
        $data['email'] = $specialist->email_encrypted
            ? $this->encryption->decrypt($specialist->email_encrypted)
            : null;
        unset($data['name_encrypted'], $data['title_encrypted'], $data['phone_encrypted'], $data['email_encrypted']);

        // Add consultation stats
        $data['consultations_stats'] = [
            'total' => $specialist->total_consultations,
            'active' => Consultation::where('specialist_id', $id)->where('status', 'active')->count(),
            'pending' => Consultation::where('specialist_id', $id)->where('status', 'pending')->count(),
            'closed' => Consultation::where('specialist_id', $id)->where('status', 'closed')->count(),
            'avg_rating' => $specialist->avg_rating,
            'response_rate' => $specialist->response_rate,
        ];

        return response()->json($data);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $specialist = Specialist::findOrFail($id);

        $request->validate([
            'name' => 'sometimes|string|max:255',
            'title' => 'sometimes|string|max:255',
            'phone' => 'sometimes|string|max:20',
            'email' => 'nullable|email|max:255',
            'specializations' => 'sometimes|array|min:1',
            'specializations.*' => 'string',
            'bio' => 'nullable|string',
            'location' => 'nullable|string|max:255',
            'availability' => 'nullable|string|max:255',
            'is_available' => 'sometimes|boolean',
            'max_active_cases' => 'sometimes|integer|min:1|max:50',
        ]);

        $updates = [];

        if ($request->has('name')) {
            $updates['name_encrypted'] = $this->encryption->encrypt($request->name);
        }
        if ($request->has('title')) {
            $updates['title_encrypted'] = $this->encryption->encrypt($request->title);
        }
        if ($request->has('phone')) {
            $phone = preg_replace('/[^0-9+]/', '', trim($request->phone));
            $phone = ltrim($phone, '+');
            $updates['phone_hash'] = $this->anonymization->generatePhoneHash($phone);
            $updates['phone_encrypted'] = $this->encryption->encrypt($phone);
        }
        if ($request->has('email')) {
            $updates['email_encrypted'] = $request->email
                ? $this->encryption->encrypt($request->email)
                : null;
        }

        $plainFields = ['specializations', 'bio', 'location', 'availability', 'is_available', 'max_active_cases'];
        foreach ($plainFields as $field) {
            if ($request->has($field)) {
                $updates[$field] = $request->$field;
            }
        }

        $specialist->update($updates);

        AuditLog::create([
            'admin_user_id' => $request->admin_user->id,
            'action' => 'specialist.updated',
            'entity_type' => 'Specialist',
            'entity_id' => $specialist->id,
            'details' => ['fields' => array_keys($updates)],
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['message' => 'Specialista aggiornato.']);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $specialist = Specialist::findOrFail($id);
        $specialist->delete();

        AuditLog::create([
            'admin_user_id' => $request->admin_user->id,
            'action' => 'specialist.deleted',
            'entity_type' => 'Specialist',
            'entity_id' => $id,
            'details' => [],
            'ip_address' => $request->ip(),
        ]);

        return response()->json(['message' => 'Specialista eliminato.']);
    }

    public function verify(Request $request, int $id): JsonResponse
    {
        $specialist = Specialist::findOrFail($id);
        $specialist->update(['is_verified' => !$specialist->is_verified]);

        AuditLog::create([
            'admin_user_id' => $request->admin_user->id,
            'action' => $specialist->is_verified ? 'specialist.verified' : 'specialist.unverified',
            'entity_type' => 'Specialist',
            'entity_id' => $specialist->id,
            'details' => ['is_verified' => $specialist->is_verified],
            'ip_address' => $request->ip(),
        ]);

        return response()->json([
            'message' => $specialist->is_verified ? 'Specialista verificato.' : 'Verifica rimossa.',
            'is_verified' => $specialist->is_verified,
        ]);
    }

    public function consultations(Request $request): JsonResponse
    {
        $query = Consultation::with(['user', 'specialist', 'analysis']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('specialist_id')) {
            $query->where('specialist_id', $request->specialist_id);
        }

        $consultations = $query->orderByDesc('created_at')->paginate(20);

        // Decrypt specialist names for display
        $consultations->getCollection()->transform(function ($consultation) {
            if ($consultation->specialist) {
                $consultation->specialist->name = $consultation->specialist->name_encrypted
                    ? $this->encryption->decrypt($consultation->specialist->name_encrypted)
                    : 'N/D';
                $consultation->specialist->title = $consultation->specialist->title_encrypted
                    ? $this->encryption->decrypt($consultation->specialist->title_encrypted)
                    : 'N/D';
                unset(
                    $consultation->specialist->name_encrypted,
                    $consultation->specialist->title_encrypted,
                    $consultation->specialist->phone_encrypted,
                    $consultation->specialist->email_encrypted,
                );
            }
            return $consultation;
        });

        return response()->json($consultations);
    }
}
