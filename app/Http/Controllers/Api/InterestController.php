<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInterestRequest;
use App\Http\Resources\InterestResource;
use App\Models\Interest;
use App\Models\Listing;
use App\Services\PlatformService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class InterestController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return InterestResource::collection(
            Interest::query()
                ->where('user_id', $request->user()->id)
                ->with('listing:id,title,price,city')
                ->latest()
                ->paginate($request->integer('per_page', 20)),
        );
    }

    public function store(StoreInterestRequest $request, Listing $listing, PlatformService $platform): JsonResponse
    {
        abort_unless($listing->status === 'published', Response::HTTP_NOT_FOUND, 'Annonce indisponible.');
        abort_if($listing->user_id === $request->user()->id, 422, 'Vous ne pouvez pas émettre d\'intérêt sur votre propre annonce.');
        abort_if(Interest::where('user_id', $request->user()->id)->where('listing_id', $listing->id)->exists(), 409, 'Vous avez déjà émis un intérêt pour cette annonce.');

        $percentage = (float) ($request->input('percentage') ?: $platform->setting('interest_percentage', '5'));
        $interest = Interest::create([
            'listing_id' => $listing->id,
            'user_id' => $request->user()->id,
            'percentage' => $percentage,
            'guaranteed_amount' => (float) $listing->price * $percentage / 100,
            'status' => 'pending',
            'note' => $request->string('note')->toString() ?: null,
        ]);

        $listing->update(['availability' => 'unavailable']);
        $platform->notify($listing->user, 'interest.received', 'Intérêt reçu pour votre bien', 'Un membre a émis un intérêt pour « '.$listing->title.' ».', ['listing_id' => $listing->id]);
        $platform->notifyAdmins('interest.pending', 'Intérêt à traiter', 'Un intérêt a été émis pour « '.$listing->title.' ».', ['interest_id' => $interest->id]);
        $platform->audit($request->user(), 'interest.created', Interest::class, $interest->id);

        return (new InterestResource($interest))->response()->setStatusCode(201);
    }

    public function destroy(Request $request, Interest $interest, PlatformService $platform): JsonResponse
    {
        abort_unless($interest->user_id === $request->user()->id && $interest->status === 'pending', Response::HTTP_FORBIDDEN);
        $interest->update(['status' => 'cancelled']);
        $this->restoreAvailability($interest->listing_id);
        $platform->audit($request->user(), 'interest.cancelled', Interest::class, $interest->id);

        return response()->json(['message' => 'Intérêt annulé.']);
    }

    public function adminIndex(Request $request): AnonymousResourceCollection
    {
        return InterestResource::collection(
            Interest::query()
                ->with(['listing:id,title,price', 'user:id,name,email'])
                ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
                ->latest()
                ->paginate($request->integer('per_page', 20)),
        );
    }

    public function update(Request $request, Interest $interest, PlatformService $platform): InterestResource
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(['processing', 'accepted', 'rejected', 'cancelled', 'completed'])],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $interest->update([
            ...$validated,
            'handled_by' => auth()->id(),
        ]);

        if (in_array($validated['status'], ['accepted', 'completed'], true)) {
            $listing = $interest->listing;
            $listing->update([
                'status' => $listing->kind === 'rent' ? 'rented' : 'sold',
                'availability' => 'unavailable',
            ]);
        } else {
            $this->restoreAvailability($interest->listing_id);
        }

        $platform->notify($interest->user, 'interest.updated', 'Suivi de votre intérêt', 'Votre dossier est désormais : '.$validated['status'].'.', ['interest_id' => $interest->id]);
        $platform->audit(auth()->user(), 'interest.updated', Interest::class, $interest->id, $validated);

        return new InterestResource($interest->load(['listing', 'user']));
    }

    private function restoreAvailability(int $listingId): void
    {
        $activeInterests = Interest::where('listing_id', $listingId)->whereIn('status', ['pending', 'processing', 'accepted'])->exists();

        if (! $activeInterests) {
            Listing::whereKey($listingId)->update(['availability' => 'available']);
        }
    }
}
