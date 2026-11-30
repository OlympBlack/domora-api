<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInterestRequest;
use App\Http\Resources\InterestResource;
use App\Models\Interest;
use App\Models\Listing;
use App\Models\User;
use App\Services\FedaPayService;
use App\Services\PlatformService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use RuntimeException;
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
        $this->ensureCanEmitInterest($request->user(), $listing);

        $percentage = (float) ($request->input('percentage') ?: $platform->setting('interest_percentage', '5'));
        $interest = $this->createInterestRecord(
            $request->user(),
            $listing,
            $percentage,
            $request->string('note')->toString() ?: null,
            $platform,
        );

        return (new InterestResource($interest))->response()->setStatusCode(201);
    }

    public function initiatePayment(Request $request, Listing $listing, FedaPayService $fedapay, PlatformService $platform): JsonResponse
    {
        $this->ensureCanEmitInterest($request->user(), $listing);

        $validated = $request->validate([
            'percentage' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $percentage = (float) ($validated['percentage'] ?? $platform->setting('interest_percentage', '5'));
        $guaranteedAmount = round((float) $listing->price * $percentage / 100, 2);

        $user = $request->user();
        $nameParts = preg_split('/\s+/', trim($user->name), 2) ?: [$user->name];
        $firstname = $nameParts[0] ?: 'Client';
        $lastname = $nameParts[1] ?? $firstname;

        try {
            $transaction = $fedapay->createTransaction([
                'amount' => $guaranteedAmount,
                'description' => 'Réservation Domora — '.$listing->title,
                'customer' => [
                    'firstname' => $firstname,
                    'lastname' => $lastname,
                    'email' => $user->email,
                ],
            ]);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'payment_url' => $transaction['payment_url'],
            'transaction_id' => $transaction['id'],
            'guaranteed_amount' => $guaranteedAmount,
            'percentage' => $percentage,
        ]);
    }

    public function confirmPayment(Request $request, Listing $listing, FedaPayService $fedapay, PlatformService $platform): JsonResponse
    {
        $this->ensureCanEmitInterest($request->user(), $listing);

        $validated = $request->validate([
            'transaction_id' => ['required', 'string', 'max:255'],
            'percentage' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $status = $fedapay->verifyTransaction($validated['transaction_id']);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        if ($status !== 'approved') {
            return response()->json([
                'message' => 'Le paiement FedaPay n’a pas été approuvé (statut : '.($status ?: 'inconnu').').',
            ], 422);
        }

        $percentage = (float) ($validated['percentage'] ?? $platform->setting('interest_percentage', '5'));
        $rawNote = trim((string) ($validated['note'] ?? ''));
        $paymentRef = 'Paiement FedaPay #'.$validated['transaction_id'];
        $note = $rawNote !== '' ? $rawNote."\n\n".$paymentRef : $paymentRef;

        $interest = $this->createInterestRecord($request->user(), $listing, $percentage, $note, $platform);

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

    private function ensureCanEmitInterest(User $user, Listing $listing): void
    {
        abort_unless($listing->status === 'published', Response::HTTP_NOT_FOUND, 'Annonce indisponible.');
        abort_if($listing->user_id === $user->id, 422, 'Vous ne pouvez pas émettre d\'intérêt sur votre propre annonce.');
        abort_if(Interest::where('user_id', $user->id)->where('listing_id', $listing->id)->exists(), 409, 'Vous avez déjà émis un intérêt pour cette annonce.');
    }

    private function createInterestRecord(User $user, Listing $listing, float $percentage, ?string $note, PlatformService $platform): Interest
    {
        $interest = Interest::create([
            'listing_id' => $listing->id,
            'user_id' => $user->id,
            'percentage' => $percentage,
            'guaranteed_amount' => (float) $listing->price * $percentage / 100,
            'status' => 'pending',
            'note' => $note,
        ]);

        $listing->update(['availability' => 'unavailable']);
        $platform->notify($listing->user, 'interest.received', 'Intérêt reçu pour votre bien', 'Un membre a émis un intérêt pour « '.$listing->title.' ».', ['listing_id' => $listing->id]);
        $platform->notifyAdmins('interest.pending', 'Intérêt à traiter', 'Un intérêt a été émis pour « '.$listing->title.' ».', ['interest_id' => $interest->id]);
        $platform->audit($user, 'interest.created', Interest::class, $interest->id);

        return $interest;
    }

    private function restoreAvailability(int $listingId): void
    {
        $activeInterests = Interest::where('listing_id', $listingId)->whereIn('status', ['pending', 'processing', 'accepted'])->exists();

        if (! $activeInterests) {
            Listing::whereKey($listingId)->update(['availability' => 'available']);
        }
    }
}
