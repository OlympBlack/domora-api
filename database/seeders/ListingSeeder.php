<?php

namespace Database\Seeders;

use App\Models\Listing;
use App\Models\ListingMedia;
use App\Models\Property;
use App\Models\RejectionReason;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ListingSeeder extends Seeder
{
    public function run(): void
    {
        $owners = User::query()->whereIn('email', [
            'agence.atlas@domora.ma',
            'mouna.immo@domora.ma',
            'bashir.conseil@domora.ma',
            'cabinet.nova@domora.ma',
            'amal@example.com',
            'karim@example.com',
        ])->get()->keyBy('email');

        $images = collect(Storage::disk('public')->files('listings'))
            ->filter(fn (string $path): bool => str_ends_with($path, '.webp'))
            ->values();

        $definitions = [
            ['owner' => 'agence.atlas@domora.ma', 'kind' => 'sale', 'title' => 'Villa contemporaine avec piscine à Anfa', 'description' => 'Villa de standing entièrement rénovée, piscine chauffée, jardin paysager et dépendances. À quelques minutes des plages et des commerces.', 'price' => 4850000, 'city' => 'Casablanca', 'status' => 'published', 'property_type' => 'villa', 'address' => 'Rue des Ormeaux, Anfa', 'neighborhood' => 'Anfa', 'latitude' => 33.5731, 'longitude' => -7.5898, 'surface' => 340, 'rooms' => 8, 'bedrooms' => 4, 'bathrooms' => 4, 'features' => ['Piscine', 'Jardin', 'Garage double', 'Climatisation'], 'certification' => 'certified'],
            ['owner' => 'mouna.immo@domora.ma', 'kind' => 'rent', 'title' => 'Appartement meublé au cœur de Rabat', 'description' => 'Appartement lumineux et meublé avec terrasse, proche du Parlement et de la gare. Disponible immédiatement pour un locataire sérieux.', 'price' => 14500, 'city' => 'Rabat', 'status' => 'published', 'property_type' => 'apartment', 'address' => 'Avenue Mohammed V', 'neighborhood' => 'Centre-ville', 'latitude' => 34.0209, 'longitude' => -6.8416, 'surface' => 96, 'rooms' => 4, 'bedrooms' => 2, 'bathrooms' => 2, 'features' => ['Meublé', 'Terrasse', 'Ascenseur'], 'certification' => 'certified'],
            ['owner' => 'bashir.conseil@domora.ma', 'kind' => 'sale', 'title' => 'Bureau open-space dans la tour de Casablanca', 'description' => 'Plateau de bureaux moderne avec salle de réunion, cuisine et vue panoramique. Idéal pour une agence ou un cabinet en croissance.', 'price' => 2750000, 'city' => 'Casablanca', 'status' => 'published', 'property_type' => 'office', 'address' => 'Boulevard Abdellatif Ben Ammar', 'neighborhood' => 'Maarif', 'latitude' => 33.5906, 'longitude' => -7.6605, 'surface' => 180, 'rooms' => 5, 'bedrooms' => 0, 'bathrooms' => 2, 'features' => ['Salle de réunion', 'Climatisation', 'Parking'], 'certification' => 'pending'],
            ['owner' => 'amal@example.com', 'kind' => 'sale', 'title' => 'Riad authentique rénové à Marrakech', 'description' => 'Riad traditionnel avec patio, fontaine et terrasse sur les toits. Rénové avec des matériaux locaux tout en conservant son charme originel.', 'price' => 2190000, 'city' => 'Marrakech', 'status' => 'published', 'property_type' => 'house', 'address' => 'Derb El Hammam, Medina', 'neighborhood' => 'Médina', 'latitude' => 31.6295, 'longitude' => -7.9811, 'surface' => 210, 'rooms' => 6, 'bedrooms' => 3, 'bathrooms' => 3, 'features' => ['Patio', 'Terrasse', 'Fontaine'], 'certification' => 'none'],
            ['owner' => 'karim@example.com', 'kind' => 'sale', 'title' => 'Terrain constructible avec vue océan à Agadir', 'description' => 'Terrain plat viabilisé, orienté sud-ouest, avec vue dégagée sur l’océan. Proche des écoles, commerces et de la corniche.', 'price' => 1180000, 'city' => 'Agadir', 'status' => 'published', 'property_type' => 'land', 'address' => 'Secteur Founty', 'neighborhood' => 'Founty', 'latitude' => 30.4278, 'longitude' => -9.5981, 'surface' => 620, 'rooms' => 0, 'bedrooms' => 0, 'bathrooms' => 0, 'features' => ['Viabilisé', 'Vue océan'], 'certification' => 'none'],
            ['owner' => 'mouna.immo@domora.ma', 'kind' => 'rent', 'title' => 'Boutique lumineuse sur la ruepiétonne de Tétouan', 'description' => 'Surface commerciale en angle, grande vitrine et arrière-boutique. Emplacement piéton très fréquenté, idéal pour une boutique de mode.', 'price' => 9500, 'city' => 'Tétouan', 'status' => 'published', 'property_type' => 'shop', 'address' => 'Rue Hassan II', 'neighborhood' => 'Centre-ville', 'latitude' => 35.5889, 'longitude' => -5.3626, 'surface' => 72, 'rooms' => 2, 'bedrooms' => 0, 'bathrooms' => 1, 'features' => ['Vitrine', 'Arrière-boutique'], 'certification' => 'none'],
            ['owner' => 'agence.atlas@domora.ma', 'kind' => 'sale', 'title' => 'Duplex avec terrasse face à la baie de Tanger', 'description' => 'Duplex haut de gamme avec grande terrasse et vue imprenable sur le détroit. Résidence sécurisée avec piscine et gym.', 'price' => 3650000, 'city' => 'Tanger', 'status' => 'published', 'property_type' => 'apartment', 'address' => 'Boulevard Pasteur', 'neighborhood' => 'Casbah', 'latitude' => 35.7672, 'longitude' => -5.7981, 'surface' => 145, 'rooms' => 5, 'bedrooms' => 3, 'bathrooms' => 2, 'features' => ['Terrasse', 'Vue mer', 'Résidence sécurisée'], 'certification' => 'certified'],
            ['owner' => 'bashir.conseil@domora.ma', 'kind' => 'sale', 'title' => 'Maison familiale avec jardin à Fès', 'description' => 'Maison spacieuse sur deux niveaux, grand jardin clos et garage. Dans un quartier résidentiel calme et proche des commodités.', 'price' => 1980000, 'city' => 'Fès', 'status' => 'published', 'property_type' => 'house', 'address' => 'Avenue Allal Ben Abdellah', 'neighborhood' => 'Ville nouvelle', 'latitude' => 34.0181, 'longitude' => -5.0078, 'surface' => 260, 'rooms' => 7, 'bedrooms' => 4, 'bathrooms' => 3, 'features' => ['Jardin', 'Garage', 'Chauffage'], 'certification' => 'none'],
            ['owner' => 'cabinet.nova@domora.ma', 'kind' => 'sale', 'title' => 'Appartement neuf à vendre à Rabat', 'description' => 'Appartement neuf avec balcony, cuisine équipée et place de stationnement. Livraison prévue prochainement dans une résidence moderne.', 'price' => 1650000, 'city' => 'Rabat', 'status' => 'pending', 'property_type' => 'apartment', 'address' => 'Rue de Tétouan', 'neighborhood' => 'Agdal', 'latitude' => 34.0106, 'longitude' => -6.8586, 'surface' => 88, 'rooms' => 4, 'bedrooms' => 2, 'bathrooms' => 1, 'features' => ['Neuf', 'Parking', 'Balcon'], 'certification' => 'none'],
            ['owner' => 'amal@example.com', 'kind' => 'rent', 'title' => 'Studio étudiant meublé près de l’université', 'description' => 'Studio fonctionnel et meublé, proche du campus et des transports. Idéal pour un étudiant ou un jeune actif.', 'price' => 4200, 'city' => 'Rabat', 'status' => 'pending', 'property_type' => 'apartment', 'address' => 'Avenue Ibn Sina', 'neighborhood' => 'Agdal', 'latitude' => 34.0154, 'longitude' => -6.8543, 'surface' => 32, 'rooms' => 2, 'bedrooms' => 1, 'bathrooms' => 1, 'features' => ['Meublé', 'Proche campus'], 'certification' => 'none'],
            ['owner' => 'karim@example.com', 'kind' => 'sale', 'title' => 'Appartement à rénover avec forte potentialité', 'description' => 'Appartement ancien à rénover dans une rue calme, avec hauteur sous plafond et belle luminosité. Proche du tramway.', 'price' => 890000, 'city' => 'Casablanca', 'status' => 'needs_correction', 'property_type' => 'apartment', 'address' => 'Rue de la Liberté', 'neighborhood' => 'Derb Ghallef', 'latitude' => 33.5821, 'longitude' => -7.6237, 'surface' => 78, 'rooms' => 4, 'bedrooms' => 2, 'bathrooms' => 1, 'features' => ['À rénover'], 'certification' => 'none'],
            ['owner' => 'mouna.immo@domora.ma', 'kind' => 'sale', 'title' => 'Local commercial avec bail en cours', 'description' => 'Local simple avec bail commercial en cours, à céder pour investisseur. Revenus locatifs existants et situation centrale.', 'price' => 760000, 'city' => 'Marrakech', 'status' => 'rejected', 'property_type' => 'shop', 'address' => 'Avenue Mohammed V', 'neighborhood' => 'Gueliz', 'latitude' => 31.6359, 'longitude' => -7.9911, 'surface' => 54, 'rooms' => 2, 'bedrooms' => 0, 'bathrooms' => 1, 'features' => ['Bail en cours'], 'certification' => 'none'],
            ['owner' => 'agence.atlas@domora.ma', 'kind' => 'sale', 'title' => 'Appartement vendu dans une résidence moderne', 'description' => 'Annonce soldée suite à une vente réalisée. Le bien bénéficiait d’une cuisine équipée et d’un balcon filant.', 'price' => 1280000, 'city' => 'Casablanca', 'status' => 'sold', 'property_type' => 'apartment', 'address' => 'Rue Lapasset', 'neighborhood' => 'Maarif', 'latitude' => 33.5898, 'longitude' => -7.6578, 'surface' => 92, 'rooms' => 4, 'bedrooms' => 2, 'bathrooms' => 2, 'features' => ['Cuisine équipée', 'Balcon'], 'certification' => 'none'],
            ['owner' => 'bashir.conseil@domora.ma', 'kind' => 'rent', 'title' => 'Appartement loué au centre de Tanger', 'description' => 'Annonce désormais louée. Appartement lumineux avec deux chambres et cuisine ouverte.', 'price' => 6800, 'city' => 'Tanger', 'status' => 'rented', 'property_type' => 'apartment', 'address' => 'Rue du Commerce', 'neighborhood' => 'Centre-ville', 'latitude' => 35.7706, 'longitude' => -5.7994, 'surface' => 84, 'rooms' => 4, 'bedrooms' => 2, 'bathrooms' => 1, 'features' => ['Meublé', 'Cuisine ouverte'], 'certification' => 'none'],
            ['owner' => 'amal@example.com', 'kind' => 'sale', 'title' => 'Annonce arrivée à échéance', 'description' => 'Annonce expirée en attente de renouvellement par le propriétaire. Le bien reste suivi dans l’historique.', 'price' => 940000, 'city' => 'Agadir', 'status' => 'expired', 'property_type' => 'apartment', 'address' => 'Avenue des FAR', 'neighborhood' => 'Al Massira', 'latitude' => 30.4167, 'longitude' => -9.5812, 'surface' => 80, 'rooms' => 4, 'bedrooms' => 2, 'bathrooms' => 1, 'features' => ['Balcon'], 'certification' => 'none'],
            ['owner' => 'karim@example.com', 'kind' => 'sale', 'title' => 'Brouillon de mise en vente', 'description' => 'Brouillon non soumis à modération, en attente de finalisation des photos et de la description.', 'price' => 620000, 'city' => 'Fès', 'status' => 'draft', 'property_type' => 'apartment', 'address' => 'Avenue de la Liberté', 'neighborhood' => 'Ville nouvelle', 'latitude' => 34.0168, 'longitude' => -5.0088, 'surface' => 68, 'rooms' => 3, 'bedrooms' => 2, 'bathrooms' => 1, 'features' => ['Brouillon'], 'certification' => 'none'],
        ];

        foreach ($definitions as $index => $definition) {
            $owner = $owners->get($definition['owner']);

            if ($owner === null) {
                continue;
            }

            $listing = $this->createListing($definition, $owner);

            if ($images->isEmpty()) {
                continue;
            }

            foreach ($images->slice($index, 3)->values() as $sortOrder => $path) {
                ListingMedia::create([
                    'listing_id' => $listing->id,
                    'property_id' => $listing->property_id,
                    'type' => 'photo',
                    'path' => $path,
                    'mime' => 'image/webp',
                    'size' => Storage::disk('public')->size($path),
                    'sort_order' => $sortOrder,
                    'moderation_status' => 'approved',
                ]);
            }
        }
    }

    private function createListing(array $definition, User $owner): Listing
    {
        $published = in_array($definition['status'], ['published', 'sold', 'rented', 'expired'], true);
        $rejected = in_array($definition['status'], ['rejected', 'needs_correction'], true);

        $property = Property::create([
            'user_id' => $owner->id,
            'property_type' => $definition['property_type'],
            'address' => $definition['address'],
            'city' => $definition['city'],
            'neighborhood' => $definition['neighborhood'],
            'latitude' => $definition['latitude'],
            'longitude' => $definition['longitude'],
            'surface' => $definition['surface'],
            'rooms' => $definition['rooms'],
            'bedrooms' => $definition['bedrooms'],
            'bathrooms' => $definition['bathrooms'],
            'floor' => fake()->numberBetween(0, 8),
            'year_built' => fake()->numberBetween(1995, 2025),
            'features' => $definition['features'],
            'description' => $definition['description'],
            'certification_status' => $definition['certification'],
        ]);

        return Listing::create([
            'user_id' => $owner->id,
            'property_id' => $property->id,
            'rejection_reason_id' => $rejected ? RejectionReason::query()->inRandomOrder()->value('id') : null,
            'kind' => $definition['kind'],
            'title' => $definition['title'],
            'description' => $definition['description'],
            'price' => $definition['price'],
            'city' => $definition['city'],
            'status' => $definition['status'],
            'availability' => in_array($definition['status'], ['sold', 'rented', 'rejected', 'expired', 'draft'], true) ? 'unavailable' : 'available',
            'is_available_immediately' => true,
            'views_count' => $published ? fake()->numberBetween(24, 640) : fake()->numberBetween(0, 18),
            'published_at' => $published ? now()->subDays(fake()->numberBetween(1, 45)) : null,
            'last_renewed_at' => $published ? now()->subDays(fake()->numberBetween(1, 20)) : null,
            'rejection_note' => $rejected ? 'Veuillez corriger les informations signalées.' : null,
        ]);
    }
}
