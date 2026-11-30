<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreWantedListingRequest;
use App\Http\Resources\ListingResource;
use App\Models\Listing;
use App\Models\Property;
use App\Models\User;
use App\Models\WantedListing;
use App\Services\PlatformService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    public function home(): JsonResponse
    {
        $featured = Listing::query()
            ->available()
            ->with(['property', 'media', 'user'])
            ->latest('published_at')
            ->limit(6)
            ->get();

        $cities = Listing::query()
            ->available()
            ->selectRaw('city, COUNT(*) as listings_count')
            ->groupBy('city')
            ->orderByDesc('listings_count')
            ->limit(8)
            ->get();

        return response()->json([
            'featured' => ListingResource::collection($featured),
            'cities' => $cities,
            'stats' => [
                'listings' => Listing::available()->count(),
                'partners' => User::active()->whereHas('roles', fn ($query) => $query->whereIn('slug', ['individual', 'professional']))->count(),
                'cities' => Property::query()->distinct('city')->count('city'),
            ],
        ]);
    }

    public function cities(): JsonResponse
    {
        return response()->json(Listing::available()->distinct()->orderBy('city')->pluck('city'));
    }

    public function wantedListings(Request $request): JsonResponse
    {
        return response()->json(
            WantedListing::query()
                ->where('status', 'published')
                ->with('user:id,name,city')
                ->latest()
                ->paginate(min(30, max(6, $request->integer('per_page', 12)))),
        );
    }

    public function storeWantedListing(StoreWantedListingRequest $request, PlatformService $platform): JsonResponse
    {
        $wantedListing = WantedListing::create([
            'user_id' => $request->user()->id,
            ...$request->safe()->only([
                'title', 'description', 'city', 'property_type', 'budget_min', 'budget_max', 'surface_min', 'rooms',
            ]),
            'status' => 'pending',
        ]);

        $platform->notifyAdmins(
            'wanted.pending',
            'Nouvelle demande de bien',
            'La demande « '.$wantedListing->title.' » attend votre validation.',
            ['wanted_listing_id' => $wantedListing->id],
        );

        return response()->json($wantedListing, 201);
    }

    public function adminWantedListings(Request $request): JsonResponse
    {
        return response()->json(
            WantedListing::query()->with('user:id,name,email')->latest()->paginate($request->integer('per_page', 20)),
        );
    }

    public function updateWantedListing(Request $request, WantedListing $wantedListing, PlatformService $platform): JsonResponse
    {
        $validated = $request->validate(['status' => ['required', 'in:pending,published,archived']]);
        $wantedListing->update($validated);
        $platform->audit(auth()->user(), 'wanted_listing.status_changed', WantedListing::class, $wantedListing->id, $validated);

        return response()->json($wantedListing);
    }
}
