<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Kktc\Database\Seeders\KktcLocationSeeder;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreOrder;
use Modules\Store\Models\StoreSection;
use Modules\User\App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesStores;
use Tests\TestCase;

class StoreApiTest extends TestCase
{
    use CreatesStores, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Accept-Language', 'tr');
        $this->seed(KktcLocationSeeder::class);
        $this->travelTo(now()->setTime(18, 30));
    }

    #[Test]
    public function stores_and_menus_are_public(): void
    {
        $store = $this->openStore();
        $section = StoreSection::addTo($store, 'Kebaplar');
        $this->product($store, ['store_section_id' => $section->getKey(), 'options' => [
            ['name' => 'Porsiyon', 'required' => true, 'max' => 1, 'choices' => [['name' => 'Tek', 'price' => 0], ['name' => 'Bir buçuk', 'price' => 95.5]]],
        ]]);
        $market = $this->openStore(changes: ['type' => Store::TYPE_MARKET, 'name' => 'Alsancak Market', 'categories' => ['grocery']]);
        $this->product($market, ['name' => 'Hellim', 'unit' => '250 g', 'stock' => 3]);

        $this->getJson('/api/v1/stores?type=restaurant')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Girne Kebap Evi')
            ->assertJsonPath('data.0.is_open', true)
            ->assertJsonPath('data.0.delivery_fee', 40)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('categories.0', ['key' => 'kebab', 'name' => 'Kebap']);
        $this->getJson('/api/v1/stores?type=market&q=HELLİM&district_id='.$this->village('Lapta'))->assertOk()->assertJsonPath('data.0.id', $market->getKey());
        $this->getJson('/api/v1/stores?type=market&district_id='.$this->village('Dipkarpaz'))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/stores')->assertUnprocessable();

        $this->getJson('/api/v1/stores/'.$store->getKey())->assertOk()
            ->assertJsonPath('sections.0.name', 'Kebaplar')
            ->assertJsonPath('sections.0.products.0.price', 249.9)
            ->assertJsonPath('sections.0.products.0.options.0.min', 1)
            ->assertJsonPath('sections.0.products.0.options.0.choices.1.price', 95.5);

        $store->suspend();
        $this->getJson('/api/v1/stores/'.$store->getKey())->assertNotFound();
        $this->postJson('/api/v1/stores/'.$store->getKey().'/quote', ['lines' => []])->assertNotFound();
    }

    #[Test]
    public function an_order_is_quoted_placed_and_followed_from_the_app(): void
    {
        [$customer, $owner] = User::factory()->count(2)->create()->all();
        $store = $this->openStore($owner);
        $product = $this->product($store, ['stock' => 5]);
        $lines = [$this->line($product, 2)];
        $base = '/api/v1/stores/'.$store->getKey();

        $quote = $this->postJson($base.'/quote', ['lines' => $lines])->assertOk()
            ->assertJsonPath('subtotal', 499.8)
            ->assertJsonPath('total', 539.8)
            ->assertJsonPath('is_ready', true)
            ->json('total_minor');
        $this->postJson($base.'/quote', ['lines' => [$this->line($product, 6)]])->assertOk()
            ->assertJsonPath('is_ready', false)
            ->assertJsonPath('lines.0.problem', 'Bu kadar stok yok.');

        $removed = $this->product($store, ['name' => 'Fırın Makarna']);
        $removed->delete();
        $this->postJson($base.'/quote', ['lines' => [...$lines, $this->line($removed, 1)]])->assertOk()
            ->assertJsonPath('subtotal', 499.8)
            ->assertJsonPath('is_ready', false)
            ->assertJsonPath('lines.1.name', 'Fırın Makarna')
            ->assertJsonPath('lines.1.problem', 'Bu ürün şu an satışta değil.');

        $payload = [...$this->delivery($store, $lines, ['total' => $quote]), 'lines' => $lines];
        $this->postJson($base.'/orders', $payload)->assertUnauthorized();

        Sanctum::actingAs($customer);
        $this->postJson($base.'/orders', [...$payload, 'total' => $quote - 100])->assertUnprocessable()->assertJsonValidationErrorFor('cart');
        $code = $this->postJson($base.'/orders', $payload)->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.can_cancel', true)
            ->assertJsonPath('data.items.0.quantity', 2)
            ->json('data.code');
        $this->postJson($base.'/orders', $payload)->assertCreated()->assertJsonPath('data.code', $code);
        $this->assertSame(1, StoreOrder::query()->count());
        $this->assertSame(3, $product->refresh()->getAttribute('stock'));
        $this->getJson('/api/v1/orders/defaults')->assertOk()->assertJson(['name' => 'Mehmet Demir', 'address' => 'Sahil Yolu 5, daire 2']);

        Sanctum::actingAs($owner);
        $merchant = '/api/v1/me/stores/'.$store->getKey();
        $this->getJson('/api/v1/me/stores')->assertOk()->assertJsonPath('data.0.waiting_orders', 1);
        $this->getJson($merchant.'/orders')->assertOk()->assertJsonPath('data.0.code', $code)->assertJsonPath('data.0.customer.phone', '0533 811 22 33');
        $this->postJson("{$merchant}/orders/{$code}/dispatch")->assertUnprocessable()->assertJsonValidationErrorFor('order');
        $this->postJson("{$merchant}/orders/{$code}/accept", ['minutes' => 30])->assertOk()->assertJsonPath('data.status', 'preparing');
        $this->postJson("{$merchant}/orders/{$code}/dispatch")->assertOk()->assertJsonPath('data.status', 'on_the_way');
        $this->postJson("{$merchant}/orders/{$code}/complete")->assertOk()->assertJsonPath('data.status', 'delivered');
        $this->getJson($merchant.'/orders')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($merchant.'/orders?box=history')->assertOk()->assertJsonPath('data.0.code', $code);
        $this->getJson('/api/v1/orders/'.$code)->assertNotFound();

        Sanctum::actingAs($customer);
        $this->postJson("/api/v1/orders/{$code}/cancel")->assertUnprocessable();
        $this->postJson("/api/v1/orders/{$code}/review", ['rating' => 5, 'review' => 'Sıcak geldi'])->assertOk()->assertJsonPath('data.can_review', false);
        $this->postJson("/api/v1/orders/{$code}/review", ['rating' => 1])->assertUnprocessable();
        $this->getJson('/api/v1/orders')->assertOk()->assertJsonPath('data.0.rating', 5)->assertJsonPath('meta.total', 1);
        $this->getJson($base)->assertOk()->assertJsonPath('data.rating', 5)->assertJsonPath('data.rating_count', 1);
    }

    #[Test]
    public function a_rejection_reaches_the_customer_in_their_language(): void
    {
        [$customer, $owner] = User::factory()->count(2)->create()->all();
        $store = $this->openStore($owner);
        app()->setLocale('en');
        $order = $this->placeOrder($store, $customer);
        app()->setLocale('tr');

        Sanctum::actingAs($owner);
        $path = "/api/v1/me/stores/{$store->getKey()}/orders/{$order->getAttribute('code')}/cancel";
        $this->postJson($path)->assertUnprocessable()->assertJsonValidationErrorFor('reason');
        $this->postJson($path, ['reason' => 'too_busy'])->assertOk()->assertJsonPath('data.cancellation', __('store::messages.reason_too_busy', [], 'en'));
    }

    #[Test]
    public function a_business_account_is_opened_and_sent_for_review_from_the_app(): void
    {
        $account = ['type' => 'market', 'business_name' => 'Köşe Market', 'phone' => '0533 811 22 33', 'district_id' => $this->village(), 'address' => 'Sahil Yolu 5'];
        $this->postJson('/api/v1/me/stores', $account)->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create());
        $this->postJson('/api/v1/me/stores', ['type' => 'kiosk'])->assertUnprocessable()->assertJsonValidationErrors(['type', 'business_name', 'phone', 'district_id', 'address']);
        $id = $this->postJson('/api/v1/me/stores', $account)->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.setup', ['details' => false, 'products' => false])
            ->assertJsonPath('data.was_ever_live', false)
            ->assertJsonPath('data.district', 'Alsancak')
            ->json('data.id');
        $store = Store::query()->findOrFail($id);
        $this->postJson("/api/v1/me/stores/{$id}/submit")->assertUnprocessable()->assertJsonValidationErrorFor('store');

        $store->updateDetails($this->storeDetails(['type' => 'market', 'name' => 'Köşe Market', 'categories' => ['grocery']]));
        $this->product($store);
        $this->getJson('/api/v1/me/stores')->assertOk()
            ->assertJsonPath('data.0.setup', ['details' => true, 'products' => true])
            ->assertJsonPath('data.0.links.settings', route('business.settings', $store));
        $this->postJson("/api/v1/me/stores/{$id}/submit")->assertOk()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.setup', null)
            ->assertJsonPath('data.status_hint', __('store::messages.store_status_pending_hint'));

        $store->refresh()->sendBack('Kapak fotoğrafı ekleyin.');
        $this->getJson('/api/v1/me/stores')->assertOk()->assertJsonPath('data.0.status', 'draft')->assertJsonPath('data.0.review_note', 'Kapak fotoğrafı ekleyin.');
    }

    #[Test]
    public function the_overview_and_past_orders_reach_the_app(): void
    {
        [$owner, $stranger] = User::factory()->count(2)->create()->all();
        $store = $this->openStore($owner);
        $this->product($store, ['price' => '300']);
        $this->product($store, ['name' => 'Ayran', 'is_available' => false]);
        $order = $this->placeOrder($store, changes: ['name' => 'Şükrü Işık']);
        $order->accept(30);
        $order->dispatchCourier();
        $order->complete();
        $order->addReview(4, 'Sıcak geldi.');
        $this->placeOrder($store)->cancel(StoreOrder::ACTOR_STORE, 'Ürün kalmadı');
        $this->placeOrder($store);
        $business = '/api/v1/me/stores/'.$store->getKey();

        Sanctum::actingAs($owner);
        $this->getJson('/api/v1/me/stores')->assertOk()->assertJsonPath('data.0.open_orders', 1)->assertJsonPath('data.0.waiting_orders', 1);
        $this->getJson($business)->assertOk()
            ->assertJsonPath('data.today', ['orders' => 2, 'delivered' => 1, 'revenue' => 340])
            ->assertJsonPath('data.sales.revenue', 340)
            ->assertJsonPath('data.sales.revenue_change', null)
            ->assertJsonPath('data.sales.cancelled', 1)
            ->assertJsonPath('data.sales.ticks', [0, 200, 400])
            ->assertJsonCount(7, 'data.sales.days')
            ->assertJsonPath('data.sales.days.6.revenue', 340)
            ->assertJsonPath('data.sales.days.6.height', 85)
            ->assertJsonPath('data.sales.days.6.label', now()->locale('tr')->isoFormat('ddd'))
            ->assertJsonPath('data.sales.days.6.name', now()->locale('tr')->isoFormat('D MMMM dddd'))
            ->assertJsonPath('data.best_sellers.0', ['name' => 'Adana Kebap', 'quantity' => 1, 'total' => 300])
            ->assertJsonPath('data.shortages.0.label', 'Tükendi')
            ->assertJsonPath('data.reviews.0.author', 'Şükrü I.');
        $this->getJson($business, ['Accept-Language' => 'en'])->assertOk()->assertJsonPath('data.sales.days.6.name', now()->locale('en')->isoFormat('dddd D MMMM'));
        $this->getJson($business.'?days=30')->assertOk()->assertJsonCount(30, 'data.sales.days')->assertJsonPath('data.sales.period', 30);

        $this->getJson($business.'/orders?box=history')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta', ['page' => 1, 'per_page' => 20, 'total' => 2, 'last_page' => 1]);
        $this->getJson($business.'/orders?box=history&q=sukru')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', $order->getAttribute('code'));

        Sanctum::actingAs($stranger);
        $this->getJson($business)->assertNotFound();
        $this->postJson($business.'/submit')->assertNotFound();
    }

    #[Test]
    public function a_business_is_paused_and_stocked_only_by_its_owner(): void
    {
        [$owner, $stranger] = User::factory()->count(2)->create()->all();
        $store = $this->openStore($owner);
        $product = $this->product($store);
        $merchant = '/api/v1/me/stores/'.$store->getKey();

        Sanctum::actingAs($owner);
        $this->postJson($merchant.'/accepting', ['accepting' => false])->assertOk()->assertJsonPath('data.is_open', false);
        $this->assertFalse($store->refresh()->isOpen());
        $this->postJson($merchant.'/accepting', ['accepting' => true])->assertOk()->assertJsonPath('data.is_open', true);
        $this->postJson("{$merchant}/products/{$product->getKey()}/availability", ['available' => false])->assertOk()->assertJsonPath('data.is_orderable', false);
        $this->getJson($merchant.'/products')->assertOk()->assertJsonPath('data.0.is_available', false);
        $this->postJson("{$merchant}/products/{$product->getKey()}/stock", ['stock' => 12])->assertOk()->assertJsonPath('data.stock', 12);
        $this->postJson("{$merchant}/products/{$product->getKey()}/stock", ['stock' => -1])->assertUnprocessable()->assertJsonValidationErrorFor('stock');
        $this->postJson("{$merchant}/products/{$product->getKey()}/stock", ['stock' => null])->assertOk()->assertJsonPath('data.stock', null);

        Sanctum::actingAs($stranger);
        $this->postJson($merchant.'/accepting', ['accepting' => false])->assertNotFound();
        $this->getJson($merchant.'/orders')->assertNotFound();
        $this->postJson("{$merchant}/products/{$product->getKey()}/availability", ['available' => true])->assertNotFound();
        $this->postJson("{$merchant}/products/{$product->getKey()}/stock", ['stock' => 5])->assertNotFound();
        $this->getJson('/api/v1/me/stores')->assertOk()->assertJsonCount(0, 'data');
    }
}
