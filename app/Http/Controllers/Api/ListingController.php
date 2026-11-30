<?php

namespace App\Http\Controllers\Api;

use App\Actions\CreateListing;
use App\Actions\RecordListingView;
use App\Actions\UpdateListing;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreListingRequest;
use App\Http\Requests\UpdateListingRequest;
use App\Http\Resources\ListingResource;
use App\Models\Listing;
use App\Services\PlatformService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class ListingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Listing::query()
            ->with(['property', 'media', 'user'])
            ->when($request->filled('q'), function ($query) use ($request): void {
                $search = '%'.mb_strtolower((string) $request->string('q')).'%';
                $query->where(function ($query) use ($search): void {
                    $query->whereRaw('LOWER(title) LIKE ?', [$search])
                        ->orWhereRaw('LOWER(description) LIKE ?', [$search])
                        ->orWhereRaw('LOWER(city) LIKE ?', [$search]);
                });
            })
            ->when($request->filled('city'), fn ($query) => $query->where('city', $request->string('city')))
            ->when($request->filled('kind'), fn ($query) => $query->where('kind', $request->string('kind')))
            ->when($request->filled('min_price'), fn ($query) => $query->where('price', '>=', $request->numeric('min_price')))
            ->when($request->filled('max_price'), fn ($query) => $query->where('price', '<=', $request->numeric('max_price')))
            ->when($request->filled('property_type'), fn ($query) => $query->whereHas('property', fn ($q) => $q->where('property_type', $request->string('property_type'))))
            ->when($request->filled('min_surface'), fn ($query) => $query->whereHas('property', fn ($q) => $q->where('surface', '>=', $request->numeric('min_surface'))))
            ->when($request->filled('max_surface'), fn ($query) => $query->whereHas('property', fn ($q) => $q->where('surface', '<=', $request->numeric('max_surface'))))
            ->when($request->filled('rooms'), fn ($query) => $query->whereHas('property', fn ($q) => $q->where('rooms', '>=', $request->integer('rooms'))))
            ->when($request->filled('availability'), fn ($query) => $query->where('availability', $request->string('availability')))
            ->when($request->boolean('immediate'), fn ($query) => $query->where('is_available_immediately', true));

        $public = ! $request->user()?->isAdmin();

        if ($public) {
            $query->available()
                ->where(function ($query): void {
                    $query->where('is_available_immediately', true)
                        ->orWhereNull('available_from')
                        ->orWhere('available_from', '<=', now()->toDateString());
                });
        }

        $sort = $request->string('sort')->toString();
        match ($sort) {
            'price_asc' => $query->orderBy('price')->orderByDesc('id'),
            'price_desc' => $query->orderByDesc('price')->orderByDesc('id'),
            'surface_desc' => $query->orderByRaw('(select surface from properties where properties.id = listings.property_id) desc')->orderByDesc('id'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };

        $perPage = min(50, max(6, $request->integer('per_page', 12)));

        return ListingResource::collection($query->paginate($perPage)->withQueryString());
    }

    public function show(Listing $listing, Request $request, RecordListingView $recordView): JsonResponse
    {
        $user = $request->user();

        if ($listing->status !== 'published' && ! ($user !== null && ($listing->user_id === $user->id || $user->isAdmin()))) {
            abort(404, 'Annonce introuvable.');
        }

        $listing->load(['property', 'media', 'user', 'rejectionReason']);

        if ($listing->status === 'published') {
            $recordView->handle($listing, $request);
        }

        $similar = Listing::query()
            ->available()
            ->where('id', '!=', $listing->id)
            ->where('city', $listing->city)
            ->with(['property', 'media', 'user'])
            ->limit(4)
            ->get();

        return response()->json([
            'listing' => new ListingResource($listing),
            'similar' => ListingResource::collection($similar),
        ]);
    }

    public function mine(Request $request): AnonymousResourceCollection
    {
        $query = $request->user()->listings()
            ->with(['property', 'media'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest()
            ->paginate(min(50, max(6, $request->integer('per_page', 12))));

        return ListingResource::collection($query);
    }

    public function store(StoreListingRequest $request, CreateListing $create): JsonResponse
    {
        $this->authorize('create', Listing::class);

        $listing = $create->handle($request->user(), $request->validated());

        return (new ListingResource($listing))->response()->setStatusCode(201);
    }

    public function update(UpdateListingRequest $request, Listing $listing, UpdateListing $update): ListingResource
    {
        $this->authorize('update', $listing);

        return new ListingResource($update->handle($listing, $request->user(), $request->validated()));
    }

    public function destroy(Listing $listing, PlatformService $platform): JsonResponse
    {
        $this->authorize('delete', $listing);

        $platform->audit(auth()->user(), 'listing.deleted', Listing::class, $listing->id);
        $listing->update(['status' => 'archived', 'availability' => 'unavailable']);
        $listing->delete();

        return response()->json(['message' => 'Annonce archivée.']);
    }

    public function republish(Listing $listing, PlatformService $platform): JsonResponse
    {
        $this->authorize('update', $listing);

        abort_unless($listing->status === 'expired', 422, 'Seules les annonces expirées peuvent être republiées.');

        $listing->update([
            'status' => 'pending',
            'availability' => 'available',
            'last_renewed_at' => now(),
            'rejection_reason_id' => null,
            'rejection_note' => null,
        ]);

        $platform->notifyAdmins(
            'moderation.pending',
            'Annonce republiée à modérer',
            'L\'annonce « '.$listing->title.' » a été republiée et attend votre validation.',
            ['listing_id' => $listing->id],
        );

        $platform->audit(auth()->user(), 'listing.republished', Listing::class, $listing->id);

        return response()->json(['message' => 'Annonce soumise à nouvelle modération.', 'data' => new ListingResource($listing->load(['property', 'media']))]);
    }

    public function updateStatus(Request $request, Listing $listing, PlatformService $platform): ListingResource
    {
        $this->authorize('updateStatus', $listing);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['available', 'unavailable', 'sold', 'rented', 'expired', 'archived'])],
        ]);

        $status = $validated['status'];

        if (in_array($status, ['available', 'unavailable'], true)) {
            // UC21: toggle availability — only allowed on published listings
            abort_unless($listing->status === 'published', 422, 'Vous ne pouvez modifier la disponibilité que d\'une annonce publiée.');

            $listing->update([
                'availability' => $status,
                'last_renewed_at' => $status === 'available' ? now() : $listing->last_renewed_at,
            ]);
        } else {
            $listing->update([
                'status' => $status,
                'availability' => 'unavailable',
            ]);
        }

        $platform->audit(auth()->user(), 'listing.status_changed', Listing::class, $listing->id, ['status' => $status]);

        return new ListingResource($listing->load(['property', 'media']));
    }
}
