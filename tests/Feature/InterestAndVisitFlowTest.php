<?php

namespace Tests\Feature;

use App\Models\Interest;
use App\Models\Listing;
use App\Models\Property;
use App\Models\Role;
use App\Models\User;
use App\Models\Visit;
use Database\Seeders\ReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InterestAndVisitFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ReferenceSeeder::class);
    }

    // ─── Interest (UC17) ───────────────────────────────────────────────────────

    public function test_member_can_emit_interest_on_published_listing(): void
    {
        $owner = $this->userWithRole('individual');
        $member = $this->userWithRole('member');
        $listing = $this->publishedListing($owner);

        $this->actingAs($member, 'sanctum')
            ->postJson("/api/v1/listings/{$listing->id}/interests")
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('interests', [
            'listing_id' => $listing->id,
            'user_id' => $member->id,
            'status' => 'pending',
        ]);
    }

    public function test_member_cannot_emit_interest_twice_on_same_listing(): void
    {
        $owner = $this->userWithRole('individual');
        $member = $this->userWithRole('member');
        $listing = $this->publishedListing($owner);

        Interest::create([
            'listing_id' => $listing->id,
            'user_id' => $member->id,
            'percentage' => 5,
            'guaranteed_amount' => 500,
            'status' => 'pending',
        ]);

        $this->actingAs($member, 'sanctum')
            ->postJson("/api/v1/listings/{$listing->id}/interests")
            ->assertStatus(409);
    }

    public function test_member_cannot_emit_interest_on_own_listing(): void
    {
        $owner = $this->userWithRole('individual');
        $listing = $this->publishedListing($owner);

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/v1/listings/{$listing->id}/interests")
            ->assertStatus(422);
    }

    public function test_after_interest_emitted_listing_availability_becomes_unavailable(): void
    {
        $owner = $this->userWithRole('individual');
        $member = $this->userWithRole('member');
        $listing = $this->publishedListing($owner);

        $this->actingAs($member, 'sanctum')
            ->postJson("/api/v1/listings/{$listing->id}/interests")
            ->assertCreated();

        $this->assertDatabaseHas('listings', [
            'id' => $listing->id,
            'availability' => 'unavailable',
        ]);
    }

    public function test_admin_completing_interest_marks_listing_as_sold_or_rented(): void
    {
        $owner = $this->userWithRole('individual');
        $member = $this->userWithRole('member');
        $admin = $this->userWithRole('functional_admin');
        $listing = $this->publishedListing($owner, 'sale');

        $interest = Interest::create([
            'listing_id' => $listing->id,
            'user_id' => $member->id,
            'percentage' => 5,
            'guaranteed_amount' => 500,
            'status' => 'pending',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/interests/{$interest->id}", ['status' => 'completed'])
            ->assertOk();

        $this->assertDatabaseHas('listings', [
            'id' => $listing->id,
            'status' => 'sold',
            'availability' => 'unavailable',
        ]);
    }

    public function test_admin_rejecting_interest_restores_listing_availability(): void
    {
        $owner = $this->userWithRole('individual');
        $member = $this->userWithRole('member');
        $admin = $this->userWithRole('functional_admin');
        $listing = $this->publishedListing($owner);
        $listing->update(['availability' => 'unavailable']);

        $interest = Interest::create([
            'listing_id' => $listing->id,
            'user_id' => $member->id,
            'percentage' => 5,
            'guaranteed_amount' => 500,
            'status' => 'pending',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/v1/admin/interests/{$interest->id}", ['status' => 'rejected'])
            ->assertOk();

        $this->assertDatabaseHas('listings', [
            'id' => $listing->id,
            'availability' => 'available',
        ]);
    }

    // ─── Visit (UC34) ──────────────────────────────────────────────────────────

    public function test_member_can_request_a_visit_on_published_listing(): void
    {
        $owner = $this->userWithRole('individual');
        $member = $this->userWithRole('member');
        $listing = $this->publishedListing($owner);

        $this->actingAs($member, 'sanctum')
            ->postJson("/api/v1/listings/{$listing->id}/visits", [
                'scheduled_at' => now()->addDays(3)->toIso8601String(),
                'message' => 'Je souhaite visiter ce bien.',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('visits', [
            'listing_id' => $listing->id,
            'requester_id' => $member->id,
            'status' => 'pending',
        ]);
    }

    public function test_owner_can_confirm_a_visit(): void
    {
        $owner = $this->userWithRole('individual');
        $member = $this->userWithRole('member');
        $listing = $this->publishedListing($owner);

        $visit = Visit::create([
            'listing_id' => $listing->id,
            'requester_id' => $member->id,
            'owner_id' => $owner->id,
            'scheduled_at' => now()->addDays(2),
            'status' => 'pending',
        ]);

        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/v1/me/visits/{$visit->id}", ['status' => 'confirmed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');
    }

    public function test_owner_can_refuse_a_visit(): void
    {
        $owner = $this->userWithRole('individual');
        $member = $this->userWithRole('member');
        $listing = $this->publishedListing($owner);

        $visit = Visit::create([
            'listing_id' => $listing->id,
            'requester_id' => $member->id,
            'owner_id' => $owner->id,
            'scheduled_at' => now()->addDays(2),
            'status' => 'pending',
        ]);

        $this->actingAs($owner, 'sanctum')
            ->patchJson("/api/v1/me/visits/{$visit->id}", ['status' => 'refused'])
            ->assertOk()
            ->assertJsonPath('data.status', 'refused');
    }

    public function test_member_cannot_visit_own_listing(): void
    {
        $owner = $this->userWithRole('individual');
        $listing = $this->publishedListing($owner);

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/v1/listings/{$listing->id}/visits", [
                'scheduled_at' => now()->addDays(3)->toIso8601String(),
            ])
            ->assertStatus(422);
    }

    public function test_member_can_initiate_and_confirm_fedapay_interest_payment(): void
    {
        config(['services.fedapay.secret_key' => 'sk_sandbox_test_12345']);

        Http::fake([
            'https://sandbox-api.fedapay.com/v1/transactions' => Http::response([
                'v1/transaction' => ['id' => 987654, 'status' => 'pending'],
            ], 200),
            'https://sandbox-api.fedapay.com/v1/transactions/987654/token' => Http::response([
                'token' => 'tok_test',
                'url' => 'https://sandbox-checkout.fedapay.com/tok_test',
            ], 200),
            'https://sandbox-api.fedapay.com/v1/transactions/987654' => Http::response([
                'v1/transaction' => ['id' => 987654, 'status' => 'approved'],
            ], 200),
        ]);

        $owner = $this->userWithRole('individual');
        $member = $this->userWithRole('member');
        $listing = $this->publishedListing($owner);

        $this->actingAs($member, 'sanctum')
            ->postJson("/api/v1/listings/{$listing->id}/interests/initiate-payment", [
                'percentage' => 10,
                'note' => 'Très intéressé',
            ])
            ->assertOk()
            ->assertJsonPath('transaction_id', '987654')
            ->assertJsonPath('payment_url', 'https://sandbox-checkout.fedapay.com/tok_test')
            ->assertJsonPath('guaranteed_amount', 1000);

        $this->actingAs($member, 'sanctum')
            ->postJson("/api/v1/listings/{$listing->id}/interests/confirm-payment", [
                'transaction_id' => '987654',
                'percentage' => 10,
                'note' => 'Très intéressé',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseHas('interests', [
            'listing_id' => $listing->id,
            'user_id' => $member->id,
            'percentage' => 10,
            'guaranteed_amount' => 1000,
        ]);

        $this->assertDatabaseHas('listings', [
            'id' => $listing->id,
            'availability' => 'unavailable',
        ]);
    }

    public function test_confirm_payment_rejects_unapproved_fedapay_transaction(): void
    {
        config(['services.fedapay.secret_key' => 'sk_sandbox_test_12345']);

        Http::fake([
            'https://sandbox-api.fedapay.com/v1/transactions/555' => Http::response([
                'v1/transaction' => ['id' => 555, 'status' => 'declined'],
            ], 200),
        ]);

        $owner = $this->userWithRole('individual');
        $member = $this->userWithRole('member');
        $listing = $this->publishedListing($owner);

        $this->actingAs($member, 'sanctum')
            ->postJson("/api/v1/listings/{$listing->id}/interests/confirm-payment", [
                'transaction_id' => '555',
            ])
            ->assertStatus(422);

        $this->assertDatabaseCount('interests', 0);
    }

    // ─── Helpers ───────────────────────────────────────────────────────────────

    private function userWithRole(string $slug, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->roles()->attach(Role::where('slug', $slug)->firstOrFail());

        return $user;
    }

    private function publishedListing(User $owner, string $kind = 'sale'): Listing
    {
        $property = Property::create([
            'user_id' => $owner->id,
            'property_type' => 'apartment',
            'address' => '1 Rue de Test',
            'city' => 'Casablanca',
            'surface' => 80,
            'rooms' => 3,
            'bedrooms' => 2,
            'bathrooms' => 1,
        ]);

        return Listing::create([
            'user_id' => $owner->id,
            'property_id' => $property->id,
            'kind' => $kind,
            'title' => 'Annonce de test',
            'description' => 'Description suffisamment longue pour le test.',
            'price' => 10000,
            'city' => 'Casablanca',
            'status' => 'published',
            'availability' => 'available',
            'is_available_immediately' => true,
            'published_at' => now(),
            'last_renewed_at' => now(),
        ]);
    }
}
