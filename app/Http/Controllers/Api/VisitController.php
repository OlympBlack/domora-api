<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVisitRequest;
use App\Http\Resources\VisitResource;
use App\Models\Listing;
use App\Models\Visit;
use App\Services\PlatformService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class VisitController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $visits = Visit::query()
            ->where('requester_id', $request->user()->id)
            ->orWhere('owner_id', $request->user()->id)
            ->with(['listing:id,title', 'requester:id,name', 'owner:id,name'])
            ->latest()
            ->paginate($request->integer('per_page', 20));

        return VisitResource::collection($visits);
    }

    public function store(StoreVisitRequest $request, Listing $listing, PlatformService $platform): JsonResponse
    {
        abort_unless($listing->status === 'published', Response::HTTP_NOT_FOUND, 'Annonce indisponible.');
        abort_if($listing->user_id === $request->user()->id, 422, 'Vous ne pouvez pas programmer une visite de votre propre bien.');

        $visit = Visit::create([
            'listing_id' => $listing->id,
            'requester_id' => $request->user()->id,
            'owner_id' => $listing->user_id,
            'scheduled_at' => $request->input('scheduled_at'),
            'message' => $request->string('message')->toString() ?: null,
            'status' => 'pending',
        ]);

        $platform->notify($listing->user, 'visit.requested', 'Demande de visite', 'Une visite a été demandée pour « '.$listing->title.' ».', ['visit_id' => $visit->id]);
        $platform->audit($request->user(), 'visit.created', Visit::class, $visit->id);

        return (new VisitResource($visit))->response()->setStatusCode(201);
    }

    public function update(Request $request, Visit $visit, PlatformService $platform): VisitResource
    {
        $validated = $request->validate(['status' => ['required', Rule::in(['confirmed', 'refused', 'cancelled'])]]);
        $userId = $request->user()->id;

        abort_unless(
            $visit->owner_id === $userId && in_array($validated['status'], ['confirmed', 'refused'], true)
                || $visit->requester_id === $userId && $validated['status'] === 'cancelled',
            Response::HTTP_FORBIDDEN,
        );

        $visit->update($validated);
        $platform->notify($visit->requester, 'visit.updated', 'Votre demande de visite', 'Statut : '.$validated['status'].'.', ['visit_id' => $visit->id]);

        return new VisitResource($visit);
    }

    public function adminIndex(Request $request): AnonymousResourceCollection
    {
        return VisitResource::collection(
            Visit::query()
                ->with(['listing:id,title', 'requester:id,name', 'owner:id,name'])
                ->latest()
                ->paginate($request->integer('per_page', 20)),
        );
    }
}
