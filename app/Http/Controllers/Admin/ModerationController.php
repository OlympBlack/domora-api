<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ModerateListing;
use App\Http\Controllers\Controller;
use App\Http\Requests\ModerateListingRequest;
use App\Http\Resources\ListingResource;
use App\Models\Listing;
use App\Models\Property;
use App\Models\User;
use App\Services\PlatformService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class ModerationController extends Controller
{
    public function listings(Request $request): AnonymousResourceCollection
    {
        $listings = Listing::query()
            ->with(['property', 'user', 'media', 'rejectionReason'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->filled('kind'), fn ($query) => $query->where('kind', $request->string('kind')))
            ->when($request->filled('city'), fn ($query) => $query->where('city', $request->string('city')))
            ->when($request->filled('q'), function ($query) use ($request): void {
                $search = '%'.mb_strtolower((string) $request->string('q')).'%';
                $query->whereRaw('LOWER(title) LIKE ?', [$search]);
            })
            ->latest()
            ->paginate(min(50, max(6, $request->integer('per_page', 12))));

        return ListingResource::collection($listings);
    }

    public function showListing(Listing $listing): JsonResponse
    {
        $listing->load(['property', 'user', 'media', 'rejectionReason']);

        return response()->json([
            'listing' => new ListingResource($listing),
            'reports_count' => $listing->reports()->count(),
        ]);
    }

    public function moderate(ModerateListingRequest $request, Listing $listing, ModerateListing $moderate): ListingResource
    {
        abort_unless(in_array($listing->status, ['pending', 'needs_correction'], true), 409, 'Cette annonce n\'est pas en attente de modération.');

        $data = $request->validated();

        return new ListingResource($moderate->handle(
            $listing,
            $request->user(),
            $data['decision'],
            isset($data['rejection_reason_id']) ? (int) $data['rejection_reason_id'] : null,
            $data['note'] ?? null,
        ));
    }

    public function storeForThirdParty(Request $request, PlatformService $platform): JsonResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'property_id' => ['nullable', 'integer'],
            'property_type' => [Rule::requiredIf(! $request->filled('property_id')), 'nullable', Rule::in(['apartment', 'house', 'villa', 'land', 'office', 'shop', 'warehouse'])],
            'address' => [Rule::requiredIf(! $request->filled('property_id')), 'nullable', 'string', 'max:255'],
            'city' => [Rule::requiredIf(! $request->filled('property_id')), 'nullable', 'string', 'max:120'],
            'neighborhood' => ['nullable', 'string', 'max:120'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'surface' => [Rule::requiredIf(! $request->filled('property_id')), 'nullable', 'numeric', 'min:1'],
            'rooms' => ['nullable', 'integer', 'min:0', 'max:100'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:100'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:100'],
            'floor' => ['nullable', 'integer', 'min:0'],
            'year_built' => ['nullable', 'integer', 'min:1800', 'max:2100'],
            'features' => ['nullable', 'array'],
            'features.*' => ['string', 'max:80'],
            'kind' => ['required', Rule::in(['sale', 'rent'])],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['required', 'string', 'min:20', 'max:10000'],
            'price' => ['required', 'numeric', 'min:1'],
            'is_available_immediately' => ['boolean'],
            'available_from' => ['nullable', 'date'],
        ]);

        $owner = User::findOrFail($validated['user_id']);

        // Resolve or create property
        $propertyId = Arr::get($validated, 'property_id');
        if ($propertyId !== null) {
            $property = Property::where('user_id', $owner->id)->findOrFail((int) $propertyId);
        } else {
            $property = Property::create([
                'user_id' => $owner->id,
                'property_type' => $validated['property_type'],
                'address' => $validated['address'],
                'city' => $validated['city'],
                'neighborhood' => Arr::get($validated, 'neighborhood'),
                'latitude' => Arr::get($validated, 'latitude'),
                'longitude' => Arr::get($validated, 'longitude'),
                'surface' => $validated['surface'],
                'rooms' => Arr::get($validated, 'rooms', 1),
                'bedrooms' => Arr::get($validated, 'bedrooms', 0),
                'bathrooms' => Arr::get($validated, 'bathrooms', 0),
                'floor' => Arr::get($validated, 'floor'),
                'year_built' => Arr::get($validated, 'year_built'),
                'features' => Arr::get($validated, 'features', []),
            ]);
        }

        // Create listing directly as published (bypass moderation per RG34)
        $listing = Listing::create([
            'user_id' => $owner->id,
            'property_id' => $property->id,
            'kind' => $validated['kind'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'price' => $validated['price'],
            'city' => $property->city,
            'status' => 'published',
            'availability' => 'available',
            'is_available_immediately' => (bool) Arr::get($validated, 'is_available_immediately', true),
            'available_from' => Arr::get($validated, 'available_from'),
            'published_at' => now(),
            'last_renewed_at' => now(),
        ]);

        $platform->notify($owner, 'listing.published', 'Annonce publiée', 'Une annonce a été publiée en votre nom par l\'administration : « '.$listing->title.' ».', ['listing_id' => $listing->id]);
        $platform->audit($request->user(), 'listing.created_for_third_party', Listing::class, $listing->id, ['owner_id' => $owner->id]);

        return (new ListingResource($listing->load(['property', 'user'])))->response()->setStatusCode(201);
    }

    public function disable(Request $request, Listing $listing, PlatformService $platform): JsonResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        $listing->update(['status' => 'disabled', 'availability' => 'unavailable', 'rejection_note' => $validated['reason']]);
        $platform->notify($listing->user, 'listing.disabled', 'Annonce désactivée', 'Votre annonce « '.$listing->title.' » a été désactivée : '.$validated['reason'], ['listing_id' => $listing->id]);
        $platform->audit($request->user(), 'listing.disabled', Listing::class, $listing->id, $validated);

        return response()->json(['message' => 'Annonce désactivée.']);
    }
}
