<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\Property;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlatformFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(ReferenceSeeder::class);
    }

    public function test_home_endpoint_returns_catalogue_overview(): void
    {
        $user = $this->userWithRole('professional', ['professional_status' => 'approved']);
        $property = $this->propertyFor($user);
        $this->publishedListing($user, $property);

        $this->getJson('/api/v1/home')
            ->assertOk()
            ->assertJsonStructure([
                'featured',
                'cities',
                'stats' => ['listings', 'partners', 'cities'],
            ])
            ->assertJsonPath('stats.listings', 1);
    }

    public function test_user_can_register_verify_and_login(): void
    {
        $response = $this->postJson('/api/v1/register', [
            'name' => 'Nouveau Membre',
            'email' => 'nouveau@example.com',
            'phone' => '+212600000000',
            'password' => 'Password!2026',
            'password_confirmation' => 'Password!2026',
            'partner_type' => 'individual',
            'consent' => true,
        ])->assertCreated();

        $token = $response->json('verification_token');
        $this->assertIsString($token);

        $this->postJson('/api/v1/email/verify', ['token' => $token])->assertOk();

        $login = $this->postJson('/api/v1/login', [
            'email' => 'nouveau@example.com',
            'password' => 'Password!2026',
        ])->assertOk();

        $this->assertIsString($login->json('token'));

        $this->withToken($login->json('token'))
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'nouveau@example.com');
    }

    public function test_partner_can_submit_listing_and_moderator_can_publish_it(): void
    {
        $partner = $this->userWithRole('professional', ['professional_status' => 'approved']);
        $moderator = $this->userWithRole('moderator');

        $this->actingAs($partner, 'sanctum')->post('/api/v1/me/listings', [
            'property_type' => 'apartment',
            'address' => '12 Rue Test',
            'city' => 'Casablanca',
            'surface' => 95,
            'rooms' => 4,
            'bedrooms' => 2,
            'bathrooms' => 1,
            'features' => ['Balcon', 'Ascenseur'],
            'kind' => 'sale',
            'title' => 'Appartement témoin à Casablanca',
            'description' => 'Un appartement lumineux, fonctionnel et proche du centre-ville.',
            'price' => 1250000,
            'submit' => '1',
            'is_available_immediately' => '1',
            'photos' => [UploadedFile::fake()->image('salon.jpg', 640, 480)],
        ])->assertCreated();

        $listing = Listing::where('title', 'Appartement témoin à Casablanca')->firstOrFail();
        $this->assertSame('pending', $listing->status);

        $response = $this->actingAs($moderator, 'sanctum')
            ->postJson("/api/v1/admin/listings/{$listing->id}/moderate", ['decision' => 'approve'])
            ->assertOk();

        $response->assertJsonPath('data.status', 'published');

        $this->getJson('/api/v1/listings')
            ->assertOk()
            ->assertJsonFragment(['title' => 'Appartement témoin à Casablanca']);
    }

    public function test_regular_user_cannot_access_admin_overview(): void
    {
        $user = $this->userWithRole('individual');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/admin/overview')
            ->assertForbidden();
    }

    public function test_visitor_can_send_contact_message_for_published_listing(): void
    {
        $owner = $this->userWithRole('professional', ['professional_status' => 'approved']);
        $listing = $this->publishedListing($owner, $this->propertyFor($owner));

        $this->postJson('/api/v1/contacts', [
            'listing_id' => $listing->id,
            'visitor_name' => 'Student Test',
            'visitor_email' => 'student@example.com',
            'visitor_phone' => '+212600000001',
            'message' => 'Bonjour, ce bien est-il toujours disponible ?',
            'consent' => true,
        ])->assertCreated()->assertJsonPath('data.status', 'new');

        $this->assertDatabaseHas('contact_messages', [
            'listing_id' => $listing->id,
            'visitor_email' => 'student@example.com',
        ]);
    }

    public function test_listing_detail_returns_a_flat_similar_collection(): void
    {
        $owner = $this->userWithRole('professional', ['professional_status' => 'approved']);
        $listing = $this->publishedListing($owner, $this->propertyFor($owner));
        $this->publishedListing($owner, $this->propertyFor($owner));

        $this->getJson("/api/v1/listings/{$listing->id}")
            ->assertOk()
            ->assertJsonStructure([
                'listing' => ['id', 'title', 'property', 'media', 'partner'],
                'similar',
            ])
            ->assertJsonPath('listing.id', $listing->id)
            ->assertJsonCount(1, 'similar');
    }

    public function test_admin_overview_returns_a_flat_queue_collection(): void
    {
        $moderator = $this->userWithRole('moderator');
        $owner = $this->userWithRole('professional', ['professional_status' => 'approved']);

        Listing::create([
            'user_id' => $owner->id,
            'property_id' => $this->propertyFor($owner)->id,
            'kind' => 'sale',
            'title' => 'Annonce en attente de test',
            'description' => 'Une annonce en attente avec une description suffisamment longue.',
            'price' => 750000,
            'city' => 'Rabat',
            'status' => 'pending',
            'availability' => 'available',
            'is_available_immediately' => true,
        ]);

        $this->actingAs($moderator, 'sanctum')
            ->getJson('/api/v1/admin/overview')
            ->assertOk()
            ->assertJsonStructure(['stats', 'monthly', 'queue'])
            ->assertJsonCount(1, 'queue');
    }

    public function test_created_member_resources_keep_the_data_wrapper(): void
    {
        $user = $this->userWithRole('individual');

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/me/saved-searches', [
                'name' => 'Alerte Rabat',
                'criteria' => ['city' => 'Rabat', 'kind' => 'sale'],
                'alerts_enabled' => true,
            ])
            ->assertCreated()
            ->assertJsonStructure(['data' => ['id', 'name', 'criteria', 'alerts_enabled', 'created_at']]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/recommendations', [
                'name' => 'Cabinet Test',
                'email' => 'cabinet@example.com',
                'phone' => '+212600000002',
                'description' => 'Agence partenaire potentielle.',
            ])
            ->assertCreated()
            ->assertJsonStructure(['data' => ['id', 'name', 'email', 'status', 'created_at']]);
    }

    private function userWithRole(string $slug, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->roles()->attach(Role::where('slug', $slug)->firstOrFail());

        return $user;
    }

    private function propertyFor(User $user): Property
    {
        return Property::create([
            'user_id' => $user->id,
            'property_type' => 'apartment',
            'address' => '4 Avenue des Tests',
            'city' => 'Rabat',
            'surface' => 88,
            'rooms' => 4,
            'bedrooms' => 2,
            'bathrooms' => 1,
        ]);
    }

    private function publishedListing(User $user, Property $property): Listing
    {
        return Listing::create([
            'user_id' => $user->id,
            'property_id' => $property->id,
            'kind' => 'sale',
            'title' => 'Annonce publiée de test',
            'description' => 'Une annonce de test avec une description suffisamment longue.',
            'price' => 990000,
            'city' => 'Rabat',
            'status' => 'published',
            'availability' => 'available',
            'is_available_immediately' => true,
            'published_at' => now(),
        ]);
    }
}
