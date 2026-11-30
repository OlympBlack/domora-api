<?php

namespace App\Console\Commands;

use App\Models\Listing;
use App\Services\PlatformService;
use Illuminate\Console\Command;

class ExpireStaleListings extends Command
{
    protected $signature = 'listings:expire-stale';

    protected $description = 'Warn owners of stale listings and expire those past grace period (RG11).';

    public function handle(PlatformService $platform): int
    {
        $expiryDays = $platform->settingInt('listing_expiry_days', 90);
        $warningDays = $platform->settingInt('listing_warning_days', 15);

        $warnCutoff = now()->subDays($expiryDays);
        $expireCutoff = now()->subDays($expiryDays + $warningDays);

        // First: expire listings that have passed the full grace period.
        Listing::query()
            ->where('status', 'published')
            ->where(function ($query) use ($expireCutoff): void {
                $query->where('last_renewed_at', '<=', $expireCutoff)
                    ->orWhere(function ($q) use ($expireCutoff): void {
                        $q->whereNull('last_renewed_at')
                            ->where('published_at', '<=', $expireCutoff);
                    });
            })
            ->chunkById(100, function ($listings) use ($platform): void {
                foreach ($listings as $listing) {
                    $listing->update(['status' => 'expired', 'availability' => 'unavailable']);
                    $platform->notify(
                        $listing->user,
                        'listing.expired',
                        'Annonce expirée',
                        'Votre annonce « '.$listing->title.' » a expiré. Vous pouvez la republier pour qu\'elle soit à nouveau en modération.',
                        ['listing_id' => $listing->id],
                    );
                    $this->line("Expired listing #{$listing->id}: {$listing->title}");
                }
            });

        // Second: warn owners whose listing is approaching expiry (but not yet past grace).
        Listing::query()
            ->where('status', 'published')
            ->where(function ($query) use ($warnCutoff, $expireCutoff): void {
                $query->whereBetween('last_renewed_at', [$expireCutoff, $warnCutoff])
                    ->orWhere(function ($q) use ($warnCutoff, $expireCutoff): void {
                        $q->whereNull('last_renewed_at')
                            ->whereBetween('published_at', [$expireCutoff, $warnCutoff]);
                    });
            })
            ->chunkById(100, function ($listings) use ($platform): void {
                foreach ($listings as $listing) {
                    $platform->notify(
                        $listing->user,
                        'listing.expiry_warning',
                        'Votre annonce est-elle toujours disponible ?',
                        'Votre annonce « '.$listing->title.' » sera expirée dans 15 jours si vous ne la renouvelez pas.',
                        ['listing_id' => $listing->id],
                    );
                    $this->line("Warned owner of listing #{$listing->id}: {$listing->title}");
                }
            });

        $this->info('Done.');

        return self::SUCCESS;
    }
}
