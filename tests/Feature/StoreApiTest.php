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

        Sanctum::actingAs($stranger);
        $this->postJson($merchant.'/accepting', ['accepting' => false])->assertNotFound();
        $this->getJson($merchant.'/orders')->assertNotFound();
        $this->postJson("{$merchant}/products/{$product->getKey()}/availability", ['available' => true])->assertNotFound();
        $this->getJson('/api/v1/me/stores')->assertOk()->assertJsonCount(0, 'data');
    }
}
