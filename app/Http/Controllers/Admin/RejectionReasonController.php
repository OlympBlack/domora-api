<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRejectionReasonRequest;
use App\Models\RejectionReason;
use App\Services\PlatformService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RejectionReasonController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(RejectionReason::orderBy('label')->get());
    }

    public function store(StoreRejectionReasonRequest $request, PlatformService $platform): JsonResponse
    {
        $reason = RejectionReason::create($request->validated());
        $platform->audit($request->user(), 'rejection_reason.created', RejectionReason::class, $reason->id);

        return response()->json($reason, 201);
    }

    public function update(Request $request, RejectionReason $rejectionReason, PlatformService $platform): JsonResponse
    {
        $validated = $request->validate([
            'label' => ['sometimes', 'string', 'max:180', Rule::unique('rejection_reasons', 'label')->ignore($rejectionReason->id)],
            'description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $rejectionReason->update($validated);
        $platform->audit($request->user(), 'rejection_reason.updated', RejectionReason::class, $rejectionReason->id);

        return response()->json($rejectionReason);
    }

    public function destroy(RejectionReason $rejectionReason, PlatformService $platform): JsonResponse
    {
        $rejectionReason->delete();
        $platform->audit($request->user(), 'rejection_reason.deleted', RejectionReason::class, $rejectionReason->id);

        return response()->json(['message' => 'Motif supprimé.']);
    }
}
