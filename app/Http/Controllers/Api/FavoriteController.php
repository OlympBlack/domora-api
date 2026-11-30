<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ListingResource;
use App\Models\Favorite;
use App\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FavoriteController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $listings = Listing::query()
            ->whereIn('id', $request->user()->favorites()->pluck('listing_id'))
            ->where('status', 'published')
            ->where('availability', 'available')
            ->with(['property', 'media', 'user'])
            ->latest()
            ->paginate(min(50, max(6, $request->integer('per_page', 12))));

        return ListingResource::collection($listings);
    }

    public function store(Request $request, Listing $listing): JsonResponse
    {
        Favorite::firstOrCreate([
            'user_id' => $request->user()->id,
            'listing_id' => $listing->id,
        ]);

        return response()->json(['message' => 'Ajouté aux favoris.'], 201);
    }

    public function destroy(Request $request, Listing $listing): JsonResponse
    {
        Favorite::where('user_id', $request->user()->id)->where('listing_id', $listing->id)->delete();

        return response()->json(['message' => 'Retiré des favoris.']);
    }
}
