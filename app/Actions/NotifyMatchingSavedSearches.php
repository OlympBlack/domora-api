<?php

namespace App\Actions;

use App\Models\Listing;
use App\Models\SavedSearch;
use App\Services\PlatformService;

class NotifyMatchingSavedSearches
{
    public function __construct(private PlatformService $platform) {}

    public function handle(Listing $listing): void
    {
        SavedSearch::query()
            ->where('alerts_enabled', true)
            ->with('user')
            ->chunkById(100, function ($searches) use ($listing): void {
                foreach ($searches as $savedSearch) {
                    if ($this->matches($savedSearch, $listing)) {
                        $this->platform->notify(
                            $savedSearch->user,
                            'search.alert',
                            'Nouvelle annonce pour « '.$savedSearch->name.' »',
                            $listing->title.' — '.$listing->city.' — '.$listing->price.' FCFA',
                            ['listing_id' => $listing->id],
                        );
                        $savedSearch->update(['last_notified_at' => now()]);
                    }
                }
            });
    }

    private function matches(SavedSearch $savedSearch, Listing $listing): bool
    {
        $criteria = $savedSearch->criteria ?? [];
        $property = $listing->property;

        if (! empty($criteria['city']) && mb_strtolower((string) $criteria['city']) !== mb_strtolower($listing->city)) {
            return false;
        }

        if (! empty($criteria['kind']) && $criteria['kind'] !== $listing->kind) {
            return false;
        }

        if (! empty($criteria['property_type']) && $criteria['property_type'] !== $property->property_type) {
            return false;
        }

        if (! empty($criteria['min_price']) && (float) $listing->price < (float) $criteria['min_price']) {
            return false;
        }

        if (! empty($criteria['max_price']) && (float) $listing->price > (float) $criteria['max_price']) {
            return false;
        }

        if (! empty($criteria['min_surface']) && (float) $property->surface < (float) $criteria['min_surface']) {
            return false;
        }

        if (! empty($criteria['rooms']) && (int) $property->rooms < (int) $criteria['rooms']) {
            return false;
        }

        return true;
    }
}
