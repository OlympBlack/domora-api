<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePropertyRequest;
use App\Http\Resources\PropertyResource;
use App\Models\Certification;
use App\Models\Property;
use App\Services\ImageOptimizer;
use App\Services\PlatformService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class PropertyController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $properties = $request->user()->properties()
            ->withCount('listings')
            ->with('certification')
            ->latest()
            ->paginate(min(50, max(6, $request->integer('per_page', 12))));

        return PropertyResource::collection($properties);
    }

    public function store(StorePropertyRequest $request, ImageOptimizer $images, PlatformService $platform): JsonResponse
    {
        $property = Property::create([
            'user_id' => $request->user()->id,
            ...$request->safe()->except(['request_certification', 'documents']),
        ]);

        if ($request->boolean('request_certification')) {
            $this->createCertification($property, $request, $images, $platform);
        }

        return (new PropertyResource($property))->response()->setStatusCode(201);
    }

    public function update(Request $request, Property $property): PropertyResource
    {
        abort_unless($property->user_id === $request->user()->id, Response::HTTP_FORBIDDEN);

        $validated = $request->validate([
            'property_type' => ['sometimes', 'string', 'max:60'],
            'address' => ['sometimes', 'string', 'max:255'],
            'city' => ['sometimes', 'string', 'max:120'],
            'neighborhood' => ['sometimes', 'nullable', 'string', 'max:120'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'surface' => ['sometimes', 'numeric', 'min:1'],
            'rooms' => ['sometimes', 'integer', 'min:0'],
            'bedrooms' => ['sometimes', 'integer', 'min:0'],
            'bathrooms' => ['sometimes', 'integer', 'min:0'],
            'features' => ['sometimes', 'nullable', 'array'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
        ]);

        $property->update($validated);

        if (isset($validated['city'])) {
            $property->listings()->update(['city' => $validated['city']]);
        }

        return new PropertyResource($property);
    }

    public function destroy(Property $property, PlatformService $platform): JsonResponse
    {
        abort_unless($property->user_id === auth()->id(), Response::HTTP_FORBIDDEN);
        abort_if($property->listings()->whereNotIn('status', ['archived', 'sold', 'rented'])->exists(), 409, 'Ce bien possède des annonces actives.');

        foreach ($property->media()->get() as $media) {
            $media->delete();
        }

        $platform->audit(auth()->user(), 'property.deleted', Property::class, $property->id);
        $property->delete();

        return response()->json(['message' => 'Bien supprimé.']);
    }

    public function requestCertification(Request $request, Property $property, ImageOptimizer $images, PlatformService $platform): JsonResponse
    {
        abort_unless($property->user_id === $request->user()->id, Response::HTTP_FORBIDDEN);
        abort_if($property->certification_status === 'certified', 409, 'Ce bien est déjà certifié.');

        $validated = $request->validate([
            'documents' => ['required', 'array', 'min:1', 'max:5'],
            'documents.*' => ['file', 'mimes:pdf,png,jpg,jpeg', 'max:4096'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->createCertification($property, $request, $images, $platform, $validated['note'] ?? null);

        return response()->json(['message' => 'Demande de certification transmise à l\'administration.'], 201);
    }

    private function createCertification(
        Property $property,
        Request $request,
        ImageOptimizer $images,
        PlatformService $platform,
        ?string $note = null,
    ): void {
        $documents = [];

        foreach ($request->allFiles()['documents'] ?? [] as $document) {
            $documents[] = $images->storeDocument($document, 'documents/certification');
        }

        Certification::updateOrCreate(
            ['property_id' => $property->id],
            ['status' => 'pending', 'documents' => $documents, 'note' => $note, 'reviewed_by' => null, 'reviewed_at' => null],
        );
        $property->update(['certification_status' => 'pending']);

        $platform->notifyAdmins(
            'certification.pending',
            'Demande de certification de bien',
            'Le bien situé au '.$property->address.' attend votre examen.',
            ['property_id' => $property->id],
        );
    }
}
