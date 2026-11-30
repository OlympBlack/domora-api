<?php

namespace App\Actions;

use App\Models\Listing;
use App\Models\ListingMedia;
use App\Services\ImageOptimizer;
use App\Services\PlatformService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class UpdateListing
{
    private const SENSITIVE_KEYS = ['price', 'city', 'kind', 'property_type', 'address', 'latitude', 'longitude', 'surface', 'rooms'];

    public function __construct(
        private ImageOptimizer $images,
        private PlatformService $platform,
    ) {}

    public function handle(Listing $listing, User $user, array $data): Listing
    {
        return DB::transaction(function () use ($listing, $user, $data): Listing {
            $sensitive = $this->hasSensitiveChange($listing, $data);

            $listing->update(array_filter([
                'title' => Arr::get($data, 'title'),
                'description' => Arr::get($data, 'description'),
                'price' => Arr::get($data, 'price'),
                'kind' => Arr::get($data, 'kind'),
                'is_available_immediately' => Arr::has($data, 'is_available_immediately')
                    ? (bool) Arr::get($data, 'is_available_immediately')
                    : null,
                'available_from' => Arr::get($data, 'available_from'),
                'status' => $sensitive && in_array($listing->status, ['published', 'pending'], true) ? 'pending' : $listing->status,
                'published_at' => $sensitive && $listing->status === 'published' ? null : $listing->published_at,
                'rejection_reason_id' => null,
                'rejection_note' => null,
                'last_renewed_at' => now(),
            ], fn ($value) => $value !== null));

            $property = $listing->property;
            $property->update(array_filter([
                'property_type' => Arr::get($data, 'property_type'),
                'address' => Arr::get($data, 'address'),
                'city' => Arr::get($data, 'city'),
                'neighborhood' => Arr::get($data, 'neighborhood'),
                'latitude' => Arr::get($data, 'latitude'),
                'longitude' => Arr::get($data, 'longitude'),
                'surface' => Arr::get($data, 'surface'),
                'rooms' => Arr::get($data, 'rooms'),
                'bedrooms' => Arr::get($data, 'bedrooms'),
                'bathrooms' => Arr::get($data, 'bathrooms'),
                'features' => Arr::get($data, 'features'),
            ], fn ($value) => $value !== null));

            if (Arr::has($data, 'city')) {
                $listing->update(['city' => $property->city]);
            }

            foreach (Arr::get($data, 'removed_media', []) as $mediaId) {
                $media = ListingMedia::where('listing_id', $listing->id)->find((int) $mediaId);

                if ($media !== null) {
                    $this->images->delete($media->path);
                    $media->delete();
                }
            }

            foreach (Arr::get($data, 'photos', []) as $index => $photo) {
                if (! $photo instanceof UploadedFile) {
                    continue;
                }

                $stored = $this->images->store($photo, 'listings');
                ListingMedia::create([
                    'listing_id' => $listing->id,
                    'property_id' => $property->id,
                    'type' => 'photo',
                    'path' => $stored['path'],
                    'mime' => $stored['mime'],
                    'size' => $stored['size'],
                    'sort_order' => 100 + $index,
                ]);
            }

            $this->platform->audit(
                $user,
                $sensitive ? 'listing.updated_needs_review' : 'listing.updated',
                Listing::class,
                $listing->id,
                ['sensitive' => $sensitive],
            );

            return $listing->load(['property', 'media']);
        });
    }

    private function hasSensitiveChange(Listing $listing, array $data): bool
    {
        foreach (self::SENSITIVE_KEYS as $key) {
            if (! Arr::has($data, $key)) {
                continue;
            }

            $current = $key === 'city' ? $listing->city : $listing->{$key};

            if ((string) $current !== (string) Arr::get($data, $key)) {
                return true;
            }
        }

        return false;
    }
}
