<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Certification;
use App\Services\PlatformService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CertificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(
            Certification::query()
                ->with(['property:id,user_id,address,city,certification_status', 'property.user:id,name,email'])
                ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
                ->latest()
                ->paginate($request->integer('per_page', 20)),
        );
    }

    public function update(Request $request, Certification $certification, PlatformService $platform): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['certified', 'rejected'])],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $certification->update([
            ...$validated,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
        ]);
        $certification->property->update(['certification_status' => $validated['status']]);

        $platform->notify(
            $certification->property->user,
            'certification.'.$validated['status'],
            'Certification de votre bien',
            'Votre bien a été '.$validated['status'].'.',
            ['property_id' => $certification->property_id],
        );
        $platform->audit(auth()->user(), 'certification.updated', Certification::class, $certification->id, $validated);

        return response()->json($certification);
    }
}
