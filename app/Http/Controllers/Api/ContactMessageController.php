<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactMessageRequest;
use App\Http\Resources\ContactMessageResource;
use App\Models\ContactMessage;
use App\Models\Listing;
use App\Services\PlatformService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class ContactMessageController extends Controller
{
    public function store(StoreContactMessageRequest $request, PlatformService $platform): JsonResponse
    {
        $listing = Listing::findOrFail($request->integer('listing_id'));
        abort_unless($listing->status === 'published', Response::HTTP_NOT_FOUND, 'Annonce indisponible.');

        $message = ContactMessage::create([
            'listing_id' => $listing->id,
            'sender_id' => $request->user()?->id,
            'visitor_name' => $request->string('visitor_name')->toString(),
            'visitor_email' => $request->string('visitor_email')->toString(),
            'visitor_phone' => $request->string('visitor_phone')->toString() ?: null,
            'message' => $request->string('message')->toString(),
            'status' => 'new',
            'consent_at' => now(),
            'ip_hash' => hash('sha256', $request->ip()),
        ]);

        $platform->notify(
            $listing->user,
            'contact.received',
            'Nouvelle demande de contact',
            $message->visitor_name.' s\'intéresse à « '.$listing->title.' ».',
            ['listing_id' => $listing->id, 'contact_id' => $message->id],
        );
        $platform->audit($request->user(), 'contact.created', ContactMessage::class, $message->id);

        return (new ContactMessageResource($message))->response()->setStatusCode(201);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $listingIds = $request->user()->listings()->pluck('id');

        $messages = ContactMessage::query()
            ->whereIn('listing_id', $listingIds)
            ->with(['listing:id,title', 'sender:id,name'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest()
            ->paginate(min(50, max(6, $request->integer('per_page', 12))));

        return ContactMessageResource::collection($messages);
    }

    public function update(Request $request, ContactMessage $contact): ContactMessageResource
    {
        $this->authorizeContact($request, $contact);
        $validated = $request->validate(['status' => ['required', Rule::in(['new', 'read', 'replied', 'archived'])]]);
        $contact->update($validated);

        return new ContactMessageResource($contact);
    }

    public function adminIndex(Request $request): AnonymousResourceCollection
    {
        $messages = ContactMessage::query()
            ->with(['listing:id,title', 'sender:id,name'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest()
            ->paginate(min(50, max(6, $request->integer('per_page', 12))));

        return ContactMessageResource::collection($messages);
    }

    private function authorizeContact(Request $request, ContactMessage $contact): void
    {
        $ownerId = $contact->listing()->value('user_id');
        abort_unless($ownerId === $request->user()->id || $request->user()->isAdmin(), Response::HTTP_FORBIDDEN);
    }
}
