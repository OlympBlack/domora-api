<?php

namespace App\Actions;

use App\Models\Listing;
use App\Models\ListingMedia;
use App\Models\Property;
use App\Models\User;
use App\Services\ImageOptimizer;
use App\Services\PlatformService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CreateListing
{
    public function __construct(
        private ImageOptimizer $images,
        private PlatformService $platform,
    ) {}

    public function handle(User $user, array $data): Listing
    {
        return DB::transaction(function () use ($user, $data): Listing {
            $property = $this->resolveProperty($user, $data);
            $submit = (bool) Arr::get($data, 'submit', true);

            $listing = Listing::create([
                'user_id' => $user->id,
                'property_id' => $property->id,
                'kind' => $data['kind'],
                'title' => $data['title'],
                'description' => $data['description'],
                'price' => $data['price'],
                'city' => $property->city,
                'status' => $submit ? 'pending' : 'draft',
                'availability' => 'available',
                'is_available_immediately' => (bool) Arr::get($data, 'is_available_immediately', true),
                'available_from' => Arr::get($data, 'available_from'),
                'last_renewed_at' => now(),
            ]);

            $this->attachMedia($listing, $property, $data);

            $this->platform->audit(
                $user,
                $submit ? 'listing.submitted' : 'listing.draft_created',
                Listing::class,
                $listing->id,
                ['title' => $listing->title],
            );

            if ($submit) {
                $this->platform->notifyAdmins(
                    'moderation.pending',
                    'Nouvelle annonce à modérer',
                    'L\'annonce « '.$listing->title.' » attend votre validation.',
                    ['listing_id' => $listing->id],
                );
            }

            return $listing->load(['property', 'media']);
        });
    }

    private function resolveProperty(User $user, array $data): Property
    {
        $propertyId = Arr::get($data, 'property_id');

        if ($propertyId !== null && $propertyId !== '') {
            return Property::where('user_id', $user->id)->findOrFail((int) $propertyId);
        }

        return Property::create([
            'user_id' => $user->id,
            'property_type' => $data['property_type'],
            'address' => $data['address'],
            'city' => $data['city'],
            'neighborhood' => Arr::get($data, 'neighborhood'),
            'latitude' => Arr::get($data, 'latitude'),
            'longitude' => Arr::get($data, 'longitude'),
            'surface' => $data['surface'],
            'rooms' => Arr::get($data, 'rooms', 1),
            'bedrooms' => Arr::get($data, 'bedrooms', 0),
            'bathrooms' => Arr::get($data, 'bathrooms', 0),
            'floor' => Arr::get($data, 'floor'),
            'year_built' => Arr::get($data, 'year_built'),
            'features' => Arr::get($data, 'features', []),
            'description' => Arr::get($data, 'description'),
        ]);
    }

    private function attachMedia(Listing $listing, Property $property, array $data): void
    {
        $photos = Arr::get($data, 'photos', []);

        foreach ($photos as $index => $photo) {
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
                'sort_order' => $index,
            ]);
        }

        foreach (Arr::get($data, 'plans', []) as $plan) {
            if (! $plan instanceof UploadedFile) {
                continue;
            }

            ListingMedia::create([
                'listing_id' => $listing->id,
                'property_id' => $property->id,
                'type' => 'plan',
                'path' => $this->images->storeDocument($plan, 'listings/plans'),
                'mime' => $plan->getClientMimeType(),
                'size' => $plan->getSize(),
                'sort_order' => 0,
                'moderation_status' => 'pending',
            ]);
        }
    }
}
