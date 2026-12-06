<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Modules\Category\Models\Category;
use Modules\Kktc\Database\Seeders\KktcCategorySeeder;
use Modules\Kktc\Database\Seeders\KktcLocationSeeder;
use Modules\Kktc\Models\Neighborhood;
use Modules\Listing\Models\Listing;
use Modules\Location\Models\City;
use Modules\Location\Models\District;
use Modules\Site\App\Support\LocalMedia;
use Modules\User\App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class KktcApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(LocalMedia::disk());
        $this->seed([KktcLocationSeeder::class, KktcCategorySeeder::class]);
    }

    #[Test]
    public function meta_lists_the_six_districts_with_villages(): void
    {
        $response = $this->getJson('/api/v1/meta')->assertOk();

        $cities = collect($response->json('locations'))->pluck('name');
        $this->assertEqualsCanonicalizing(['Gazimağusa', 'Girne', 'Güzelyurt', 'İskele', 'Lefke', 'Lefkoşa'], $cities->all());

        $lefke = collect($response->json('locations'))->firstWhere('name', 'Lefke');
        $this->assertContains('Gemikonağı', collect($lefke['districts'])->pluck('name'));
        $this->assertSame('TRY', $response->json('default_currency'));
        $this->assertNotEmpty($response->json('categories'));
    }

    #[Test]
    public function a_user_can_register_and_read_their_profile(): void
    {
        $token = $this->postJson('/api/v1/auth/register', [
            'name' => 'Ayşe',
            'email' => 'ayse@example.com',
            'password' => 'gizli-sifre-123',
            'accept_terms' => true,
        ])->assertCreated()->json('token');

        $this->withToken($token)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'ayse@example.com');

        $this->postJson('/api/v1/auth/login', ['email' => 'ayse@example.com', 'password' => 'yanlis'])
            ->assertUnprocessable();
    }

    #[Test]
    public function a_listing_is_created_with_kktc_location_and_found_by_village(): void
    {
        $seller = User::factory()->create();
        Sanctum::actingAs($seller);
        $village = $this->village('Lefke', 'Gemikonağı');

        $response = $this->post('/api/v1/listings', [
            'title' => 'Az kullanılmış bisiklet',
            'description' => 'Kampüse gidip gelmek için kullandım.',
            'price' => 2500,
            'currency' => 'TRY',
            'category_id' => $this->leafCategory()->id,
            'district_id' => $village->id,
            'condition' => 'good',
            'images' => [UploadedFile::fake()->image('bisiklet.jpg', 1200, 900)],
        ], ['Accept' => 'application/json'])->assertCreated();

        $response->assertJsonPath('data.location.city', 'Lefke')
            ->assertJsonPath('data.location.district', 'Gemikonağı')
            ->assertJsonPath('data.condition', 'good');
        $this->assertCount(1, $response->json('data.images'));

        $this->getJson('/api/v1/listings?district_id='.$village->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.title', 'Az kullanılmış bisiklet');

        $this->getJson('/api/v1/listings?district_id='.$this->village('Girne', 'Alsancak')->id)
            ->assertOk()
            ->assertJsonPath('meta.total', 0);
    }

    #[Test]
    public function a_neighborhood_from_another_village_is_rejected(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $lapta = Neighborhood::query()->where('name', 'Tınaztepe')->firstOrFail();

        $this->post('/api/v1/listings', [
            'title' => 'Masa',
            'category_id' => $this->leafCategory()->id,
            'district_id' => $this->village('Lefke', 'Lefke')->id,
            'neighborhood_id' => $lapta->id,
            'images' => [UploadedFile::fake()->image('masa.jpg')],
        ], ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('district_id');
    }

    #[Test]
    public function offers_follow_the_buyer_and_seller_rules(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listingFor($seller);

        Sanctum::actingAs($seller);
        $this->postJson("/api/v1/listings/{$listing->id}/offers", ['amount' => 100])->assertUnprocessable();

        Sanctum::actingAs($buyer);
        $offerId = $this->postJson("/api/v1/listings/{$listing->id}/offers", ['amount' => 2000, 'message' => 'Olur mu?'])
            ->assertCreated()->json('data.id');

        $this->postJson("/api/v1/offers/{$offerId}/accept")->assertForbidden();

        Sanctum::actingAs($seller);
        $this->postJson("/api/v1/offers/{$offerId}/accept")->assertOk()->assertJsonPath('data.status', 'accepted');
    }

    #[Test]
    public function messages_are_delivered_and_deposit_requests_raise_a_warning(): void
    {
        $seller = User::factory()->create();
        $buyer = User::factory()->create();
        $listing = $this->listingFor($seller);

        Sanctum::actingAs($buyer);
        $conversationId = $this->postJson("/api/v1/listings/{$listing->id}/conversation", ['message' => 'Merhaba, hâlâ satılık mı?'])
            ->assertCreated()->json('conversation.id');

        Sanctum::actingAs($seller);
        $this->postJson("/api/v1/conversations/{$conversationId}/messages", ['message' => 'Evet, önce 500 TL kapora gönderin'])
            ->assertCreated()
            ->assertJsonPath('message.is_mine', true);

        Sanctum::actingAs($buyer);
        $thread = $this->getJson("/api/v1/conversations/{$conversationId}")->assertOk();
        $this->assertCount(2, $thread->json('messages'));
        $this->assertNotNull($thread->json('warning'));
    }

    #[Test]
    public function three_reports_from_different_users_take_a_listing_down(): void
    {
        $listing = $this->listingFor(User::factory()->create());

        foreach (User::factory()->count(3)->create() as $reporter) {
            Sanctum::actingAs($reporter);
            $this->postJson('/api/v1/reports', [
                'subject_type' => 'listing',
                'subject_id' => $listing->id,
                'reason' => 'fraud',
            ])->assertCreated();
        }

        $this->assertSame('pending', $listing->refresh()->statusValue());
        $this->assertSame('reported', $listing->moderation_status);
    }

    #[Test]
    public function ai_endpoints_degrade_gracefully_without_a_provider_key(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->post('/api/v1/ai/listing-draft', [
            'image' => UploadedFile::fake()->image('telefon.jpg'),
        ], ['Accept' => 'application/json'])->assertStatus(503)->assertJsonPath('error', 'ai_disabled');

        $this->postJson('/api/v1/ai/price-suggestion', ['title' => 'iPhone 13'])
            ->assertOk()
            ->assertJsonPath('source', 'similar_listings');
    }

    #[Test]
    public function realtime_channel_auth_requires_a_token(): void
    {
        $this->postJson('/api/v1/broadcasting/auth', ['socket_id' => '1.1', 'channel_name' => 'private-users.1.inbox'])
            ->assertUnauthorized();
    }

    #[Test]
    public function saving_a_village_fills_the_district_and_city_names(): void
    {
        $listing = $this->listingFor(User::factory()->create());
        $village = $this->village('Girne', 'Lapta');
        $quarter = Neighborhood::query()->where('district_id', $village->id)->where('name', 'Tınaztepe')->firstOrFail();

        $listing->forceFill(['district_id' => $village->id, 'neighborhood_id' => $quarter->id])->save();

        $this->assertSame('Girne', $listing->refresh()->city);
        $this->assertSame('Lapta', $listing->district);
        $this->assertSame('Tınaztepe', $listing->neighborhood);
        $this->assertSame('Tınaztepe, Lapta, Girne', $listing->placeLabel());
    }

    #[Test]
    public function the_web_browse_filter_narrows_by_village(): void
    {
        $listing = $this->listingFor(User::factory()->create());
        $other = $this->village('Lefke', 'Gemikonağı');

        $this->assertSame(1, Listing::query()->forBrowseFilters(['district_id' => $listing->district_id])->count());
        $this->assertSame(0, Listing::query()->forBrowseFilters(['district_id' => $other->id])->count());
    }

    #[Test]
    public function a_user_can_delete_their_account(): void
    {
        $user = User::factory()->create(['password' => 'gizli-sifre-123']);
        $listing = $this->listingFor($user);
        Sanctum::actingAs($user);

        $this->deleteJson('/api/v1/me', ['password' => 'gizli-sifre-123'])->assertOk();

        $this->assertSoftDeleted($user);
        $this->assertSoftDeleted($listing);
    }

    private function village(string $city, string $name): District
    {
        $cityId = City::query()->where('name', $city)->value('id');

        return District::query()->where('city_id', $cityId)->where('name', $name)->firstOrFail();
    }

    private function leafCategory(): Category
    {
        return Category::query()->active()->whereNotNull('parent_id')->orderBy('id')->firstOrFail();
    }

    private function listingFor(User $user): Listing
    {
        $village = $this->village('Lefke', 'Lefke');

        $listing = Listing::createFromFrontend([
            'title' => 'Çalışma masası',
            'price' => 3000,
            'currency' => 'TRY',
            'category_id' => $this->leafCategory()->id,
            'country' => 'KKTC',
            'city' => 'Lefke',
        ], $user->getKey());

        $listing->forceFill(['district_id' => $village->id, 'district' => $village->name])->save();

        return $listing;
    }
}
