<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Services\PlatformService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function listings(PlatformService $platform): StreamedResponse
    {
        $platform->audit(auth()->user(), 'export.listings', Listing::class, null);

        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['ID', 'Titre', 'Type', 'Ville', 'Prix', 'Statut', 'Vues', 'Annonceur', 'Publiée le']);

            Listing::query()
                ->with(['property', 'user'])
                ->latest()
                ->lazyById(200)
                ->each(function (Listing $listing) use ($handle): void {
                    fputcsv($handle, [
                        $listing->id,
                        $listing->title,
                        $listing->kind,
                        $listing->city,
                        $listing->price,
                        $listing->status,
                        $listing->views_count,
                        $listing->user->name,
                        $listing->published_at?->toDateString(),
                    ]);
                });

            fclose($handle);
        }, 'domora-annonces-'.now()->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
