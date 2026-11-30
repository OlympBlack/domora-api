<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Certification;
use App\Models\ContactMessage;
use App\Models\Favorite;
use App\Models\Interest;
use App\Models\Listing;
use App\Models\ListingView;
use App\Models\Notification;
use App\Models\Property;
use App\Models\Recommendation;
use App\Models\Report;
use App\Models\SavedSearch;
use App\Models\User;
use App\Models\Visit;
use App\Models\WantedListing;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class InteractionSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@domora.ma')->firstOrFail();
        $moderator = User::where('email', 'moderateur@domora.ma')->firstOrFail();
        $members = User::whereIn('email', ['amal@example.com', 'karim@example.com', 'salma@example.com', 'youssef@example.com'])->get()->keyBy('email');
        $visitor = User::where('email', 'visiteur@example.com')->firstOrFail();
        $professional = User::where('email', 'agence.atlas@domora.ma')->firstOrFail();
        $published = Listing::where('status', 'published')->get();
        $sold = Listing::where('status', 'sold')->first();
        $pending = Listing::where('status', 'pending')->first();

        foreach ($published->take(6) as $index => $listing) {
            ContactMessage::create([
                'listing_id' => $listing->id,
                'sender_id' => $index % 2 === 0 ? $members->values()[$index % $members->count()]->id : null,
                'visitor_name' => fake()->name(),
                'visitor_email' => fake()->safeEmail(),
                'visitor_phone' => '+212 6'.fake()->numerify('########'),
                'message' => 'Bonjour, je souhaite obtenir plus d’informations et organiser une visite pour ce bien.',
                'consent_at' => now()->subDays($index + 1),
                'status' => ['new', 'read', 'replied'][$index % 3],
                'ip_hash' => hash('sha256', 'seed-'.$index),
            ]);
        }

        foreach ($members as $member) {
            foreach ($published->random(min(3, $published->count())) as $listing) {
                Favorite::firstOrCreate(['user_id' => $member->id, 'listing_id' => $listing->id]);
            }
        }

        SavedSearch::firstOrCreate([
            'user_id' => $members['amal@example.com']->id,
            'name' => 'Appartements à Rabat',
        ], [
            'criteria' => ['city' => 'Rabat', 'kind' => 'rent', 'property_type' => 'apartment', 'max_price' => 15000],
            'alerts_enabled' => true,
        ]);
        SavedSearch::firstOrCreate([
            'user_id' => $members['karim@example.com']->id,
            'name' => 'Villas à Casablanca',
        ], [
            'criteria' => ['city' => 'Casablanca', 'kind' => 'sale', 'property_type' => 'villa', 'min_surface' => 250],
            'alerts_enabled' => true,
        ]);
        SavedSearch::firstOrCreate([
            'user_id' => $members['salma@example.com']->id,
            'name' => 'Biens entre 1 et 2 millions',
        ], [
            'criteria' => ['kind' => 'sale', 'min_price' => 1000000, 'max_price' => 2000000],
            'alerts_enabled' => false,
        ]);

        $interestCases = [
            [$members['amal@example.com'], $published->get(0), 'pending'],
            [$members['karim@example.com'], $published->get(1), 'processing'],
            [$members['salma@example.com'], $sold, 'accepted'],
            [$visitor, $published->get(2), 'rejected'],
        ];

        foreach ($interestCases as [$user, $listing, $status]) {
            if ($user === null || $listing === null) {
                continue;
            }

            Interest::firstOrCreate([
                'user_id' => $user->id,
                'listing_id' => $listing->id,
            ], [
                'percentage' => 5,
                'guaranteed_amount' => (float) $listing->price * 0.05,
                'status' => $status,
                'note' => 'Intérêt sérieux, disponible pour une visite rapidement.',
            ]);
        }

        $visitCases = [
            [$members['youssef@example.com'], $published->get(0), 'pending', 2],
            [$members['salma@example.com'], $published->get(1), 'confirmed', 4],
            [$members['karim@example.com'], $published->get(3), 'refused', -1],
        ];

        foreach ($visitCases as [$requester, $listing, $status, $days]) {
            if ($listing === null) {
                continue;
            }

            Visit::create([
                'listing_id' => $listing->id,
                'requester_id' => $requester->id,
                'owner_id' => $listing->user_id,
                'scheduled_at' => now()->addDays($days)->setTime(10, 0),
                'message' => 'Je souhaite visiter le bien en semaine si possible.',
                'status' => $status,
            ]);
        }

        $reporters = [$visitor, $members['amal@example.com'], $members['karim@example.com'], $members['salma@example.com']];

        if ($published->count() > 6) {
            foreach (array_slice($reporters, 0, 3) as $index => $reporter) {
                Report::firstOrCreate([
                    'reporter_id' => $reporter->id,
                    'reportable_type' => Listing::class,
                    'reportable_id' => $published[6]->id,
                ], [
                    'reason' => ['Annonce trompeuse', 'Prix incohérent', 'Photos non conformes'][$index],
                    'details' => 'Les informations ne semblent pas correspondre au bien visité.',
                ]);
            }
        }

        if ($published->count() > 7) {
            Report::firstOrCreate([
                'reporter_id' => $members['youssef@example.com']->id,
                'reportable_type' => Listing::class,
                'reportable_id' => $published[7]->id,
            ], [
                'reason' => 'Coordonnées interdites',
                'details' => 'Un numéro de téléphone apparaît dans la description.',
                'status' => 'resolved',
                'handled_by' => $moderator->id,
                'resolution_note' => 'Coordonnées retirées après correction.',
            ]);
        }

        if ($pending !== null) {
            Certification::firstOrCreate([
                'property_id' => $pending->property_id,
            ], [
                'status' => 'pending',
                'documents' => ['documents/certification/titre-foncier.pdf'],
                'note' => 'Demande de certification en attente de vérification.',
            ]);
        }

        $certifiedProperty = Property::where('certification_status', 'certified')->first();

        if ($certifiedProperty !== null) {
            Certification::firstOrCreate([
                'property_id' => $certifiedProperty->id,
            ], [
                'status' => 'certified',
                'documents' => ['documents/certification/titre-foncier.pdf', 'documents/certification/plan.pdf'],
                'note' => 'Documents vérifiés et conformes.',
                'reviewed_by' => $moderator->id,
                'reviewed_at' => now()->subDays(12),
            ]);
        }

        $recommendations = [
            ['Agence Horizon', 'horizon@example.com', '+212 6'.fake()->numerify('########'), 'pending', null],
            ['Dar Atlas Promotion', 'dar.atlas@example.com', '+212 6'.fake()->numerify('########'), 'invited', Str::random(64)],
            ['Immo Souss', 'immo.souss@example.com', null, 'rejected', null],
        ];

        foreach ($recommendations as [$name, $email, $phone, $status, $token]) {
            Recommendation::firstOrCreate(['email' => $email], [
                'recommender_id' => $members['amal@example.com']->id,
                'name' => $name,
                'phone' => $phone,
                'description' => 'Annonceur sérieux avec un portefeuille de biens à Casablanca.',
                'status' => $status,
                'invitation_token' => $token,
                'invited_at' => $token === null ? null : now()->subDays(3),
                'expires_at' => $token === null ? null : now()->addDays(27),
            ]);
        }

        $notifications = [
            [$professional, 'listing.published', 'Annonce publiée', 'Votre annonce est désormais visible par tous les visiteurs.'],
            [$professional, 'contact.received', 'Nouveau contact', 'Un visiteur a envoyé une demande pour votre annonce.'],
            [$members['amal@example.com'], 'interest.updated', 'Intérêt en cours', 'Votre dossier d’intérêt est en cours de traitement.'],
            [$members['karim@example.com'], 'search.alert', 'Nouvelle annonce', 'Une nouvelle annonce correspond à votre recherche sauvegardée.'],
            [$visitor, 'account.created', 'Bienvenue', 'Votre compte visiteur est actif.'],
        ];

        foreach ($notifications as [$user, $type, $title, $body]) {
            Notification::create([
                'user_id' => $user->id,
                'type' => $type,
                'title' => $title,
                'body' => $body,
                'data' => ['source' => 'seeder'],
                'read_at' => fake()->boolean(30) ? now()->subDay() : null,
            ]);
        }

        $audits = [
            [$admin, 'listing.moderated', Listing::class, $published->first()?->id],
            [$moderator, 'listing.moderated', Listing::class, $published->get(1)?->id],
            [$admin, 'user.created', User::class, $professional->id],
            [$moderator, 'report.updated', Report::class, Report::query()->value('id')],
            [$admin, 'settings.updated', null, null],
        ];

        foreach ($audits as [$user, $action, $subjectType, $subjectId]) {
            AuditLog::create([
                'user_id' => $user->id,
                'action' => $action,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'details' => ['source' => 'seeder'],
                'ip' => '127.0.0.1',
                'created_at' => now()->subDays(fake()->numberBetween(1, 20)),
            ]);
        }

        foreach ($published as $listing) {
            for ($index = 0; $index < fake()->numberBetween(3, 8); $index++) {
                ListingView::create([
                    'listing_id' => $listing->id,
                    'visitor_key' => hash('sha256', 'seeder-'.$listing->id.'-'.$index),
                    'created_at' => now()->subDays(fake()->numberBetween(0, 30)),
                ]);
            }
        }

        $wantedListings = [
            [$members['amal@example.com'], 'Recherche d’un appartement à Rabat', 'Appartement meublé ou semi-meublé, proche du centre.', 'Rabat', 'apartment', 8000, 16000, 70],
            [$members['youssef@example.com'], 'Recherche d’une villa à Tanger', 'Villa avec jardin et piscine, idéalement face à la mer.', 'Tanger', 'villa', 2500000, 5000000, 250],
            [$visitor, 'Recherche d’un terrain à Agadir', 'Terrain constructible viabilisé dans un quartier résidentiel.', 'Agadir', 'land', 800000, 1500000, 500],
        ];

        foreach ($wantedListings as [$user, $title, $description, $city, $type, $min, $max, $surface]) {
            WantedListing::create([
                'user_id' => $user->id,
                'title' => $title,
                'description' => $description,
                'city' => $city,
                'property_type' => $type,
                'budget_min' => $min,
                'budget_max' => $max,
                'surface_min' => $surface,
                'rooms' => null,
                'status' => 'published',
            ]);
        }
    }
}
