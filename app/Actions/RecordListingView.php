<?php

namespace App\Actions;

use App\Models\Listing;
use App\Models\ListingView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecordListingView
{
    public function handle(Listing $listing, Request $request): void
    {
        $visitorKey = hash('sha256', $request->ip().'|'.$request->userAgent().'|'.now()->toDateString());

        DB::transaction(function () use ($listing, $visitorKey): void {
            $created = ListingView::firstOrCreate([
                'listing_id' => $listing->id,
                'visitor_key' => $visitorKey,
            ]);

            if ($created->wasRecentlyCreated) {
                $listing->increment('views_count');
            }
        });
    }
}
