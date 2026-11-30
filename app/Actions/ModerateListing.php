<?php

namespace App\Actions;

use App\Models\Listing;
use App\Models\User;
use App\Services\PlatformService;
use Illuminate\Support\Facades\DB;

class ModerateListing
{
    public function __construct(
        private PlatformService $platform,
        private NotifyMatchingSavedSearches $notifySearches,
    ) {}

    public function handle(Listing $listing, User $moderator, string $decision, ?int $reasonId, ?string $note): Listing
    {
        return DB::transaction(function () use ($listing, $moderator, $decision, $reasonId, $note): Listing {
            $status = match ($decision) {
                'approve' => 'published',
                'correction' => 'needs_correction',
                'reject' => 'rejected',
                default => throw new \InvalidArgumentException('Décision de modération invalide.'),
            };

            $listing->update([
                'status' => $status,
                'rejection_reason_id' => in_array($decision, ['correction', 'reject'], true) ? $reasonId : null,
                'rejection_note' => in_array($decision, ['correction', 'reject'], true) ? $note : null,
                'published_at' => $decision === 'approve' ? now() : null,
            ]);

            $message = match ($decision) {
                'approve' => 'Votre annonce « '.$listing->title.' » est publiée.',
                'correction' => 'Votre annonce « '.$listing->title.' » nécessite une correction.',
                default => 'Votre annonce « '.$listing->title.' » a été rejetée.',
            };

            $this->platform->notify($listing->user, 'listing.'.$status, 'Statut de votre annonce', $message, [
                'listing_id' => $listing->id,
                'status' => $status,
            ]);
            $this->platform->audit($moderator, 'listing.moderated', Listing::class, $listing->id, [
                'decision' => $decision,
                'reason_id' => $reasonId,
            ]);

            if ($decision === 'approve') {
                $this->notifySearches->handle($listing);
            }

            return $listing->load(['property', 'media', 'rejectionReason']);
        });
    }
}
