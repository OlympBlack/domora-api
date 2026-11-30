<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\ListingResource;
use App\Models\ContactMessage;
use App\Models\Interest;
use App\Models\Listing;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function overview(): JsonResponse
    {
        $monthly = [];

        for ($month = 5; $month >= 0; $month--) {
            $start = now()->subMonths($month)->startOfMonth();
            $end = now()->subMonths($month)->endOfMonth();
            $monthly[] = [
                'label' => $start->translatedFormat('M Y'),
                'listings' => Listing::whereBetween('created_at', [$start, $end])->count(),
                'contacts' => ContactMessage::whereBetween('created_at', [$start, $end])->count(),
            ];
        }

        return response()->json([
            'stats' => [
                'users' => User::count(),
                'partners' => User::whereHas('roles', fn ($query) => $query->whereIn('slug', ['individual', 'professional']))->count(),
                'pending_listings' => Listing::where('status', 'pending')->count(),
                'published_listings' => Listing::where('status', 'published')->count(),
                'sold_listings' => Listing::where('status', 'sold')->count(),
                'rented_listings' => Listing::where('status', 'rented')->count(),
                'contacts' => ContactMessage::count(),
                'pending_reports' => Report::where('status', 'pending')->count(),
                'pending_interests' => Interest::where('status', 'pending')->count(),
                'total_views' => (int) Listing::sum('views_count'),
            ],
            'monthly' => $monthly,
            'queue' => ListingResource::collection(
                Listing::where('status', 'pending')->with(['property', 'user', 'media'])->latest()->limit(5)->get(),
            ),
        ]);
    }
}
