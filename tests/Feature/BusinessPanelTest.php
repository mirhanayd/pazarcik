<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Modules\Kktc\Database\Seeders\KktcLocationSeeder;
use Modules\Notification\Models\UserNotification;
use Modules\Site\App\Support\LocalMedia;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreOrder;
use Modules\Store\Models\StoreProduct;
use Modules\Store\Support\OpeningHours;
use Modules\Store\Support\SalesReport;
use Modules\User\App\Models\Profile;
use Modules\User\App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\Concerns\CreatesStores;
use Tests\TestCase;

class BusinessPanelTest extends TestCase
{
    use CreatesStores, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(LocalMedia::disk());
        $this->withoutVite();
        app()->setLocale('tr');
        $this->seed(KktcLocationSeeder::class);
        $this->travelTo(Carbon::parse('2026-12-23 18:30', config('app.timezone')));
    }

    #[Test]
    public function a_restaurant_opens_an_account_and_goes_live(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin'));

        $this->get(route('business.index'))->assertOk()->assertSee('Restoran hesabı aç')->assertSee('Market hesabı aç');
        $this->get(route('business.register', ['type' => 'restaurant']))->assertOk()->assertSee('Yetkilinin adı soyadı');
        $this->post(route('business.register'), [...$this->account(), 'email' => 'gecersiz', 'district_id' => 999999, 'terms' => null])
            ->assertSessionHasErrors(['email', 'district_id', 'terms']);
        $this->assertSame(0, Store::query()->count());

        $this->post(route('business.register'), $this->account())->assertSessionHasNoErrors();
        $store = Store::query()->firstOrFail();
        $owner = User::query()->where('email', 'ali@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($owner);
        $this->assertSame([Store::STATUS_DRAFT, 'girne-kebap-evi', 'Girne', (int) $owner->getKey()], [
            $store->getAttribute('status'), $store->getAttribute('slug'), $store->getAttribute('city'), (int) $store->getAttribute('user_id'),
        ]);
        $this->assertSame('0533 811 22 33', Profile::phoneForUser($owner));

        $this->get(route('business.index'))->assertRedirect(route('business.show', $store));
        $this->get(route('business.show', $store))->assertOk()->assertSee('Yayına hazırlık')->assertDontSee('Bugünkü ciro');
        $this->post(route('business.submit', $store))->assertSessionHasErrors('store');
        $this->get(route('business.products.index', $store))->assertOk()->assertSee('Kuruluma devam edin');

        $this->get(route('business.settings', $store))->assertOk()->assertSee('Kebap')->assertDontSee('Manav');
        $this->put(route('business.update', $store), [
            ...$this->storeDetails(['accepts_cash' => '1', 'accepts_card' => null, 'opening_hours' => null]),
            'hours' => [3 => ['open' => '1', 'from' => '18:00', 'to' => '02:00'], 6 => ['from' => '10:00', 'to' => '22:00']],
            'cover' => UploadedFile::fake()->image('kapak.jpg', 1600, 900),
        ])->assertSessionHasNoErrors()->assertRedirect(route('business.show', $store));
        $this->post(route('business.products.store', $store), ['name' => 'Adana Kebap', 'price' => '249.90', 'is_available' => '1'])->assertSessionHasNoErrors();

        $store->refresh();
        $this->assertSame([3 => ['from' => '18:00', 'to' => '02:00']], $store->hours()->toArray());
        $this->assertNotNull($store->coverUrl());
        $this->assertTrue($store->isSetUp());
        $this->assertSame(0, UserNotification::unreadCountForUser((int) $admin->getKey()));

        $this->post(route('business.submit', $store))->assertSessionHasNoErrors()->assertRedirect(route('business.show', $store));
        $this->assertSame(Store::STATUS_PENDING, $store->refresh()->getAttribute('status'));
        $this->assertSame(1, UserNotification::unreadCountForUser((int) $admin->getKey()));
        $this->get(route('business.show', $store))->assertOk()->assertSee('İşletmeniz inceleniyor');
        $this->get(route('stores.restaurants'))->assertOk()->assertDontSee('Girne Kebap Evi');
        $this->actingAs($admin)->get(route('stores.show', $store))->assertNotFound();

        $store->approve();
        $this->get(route('stores.restaurants'))->assertOk()->assertSee('Girne Kebap Evi');
        $this->get(route('stores.markets'))->assertOk()->assertDontSee('Girne Kebap Evi');
        $this->get(route('stores.show', $store))->assertOk()->assertSee('Adana Kebap');
        $this->assertSame(1, UserNotification::unreadCountForUser((int) $owner->getKey()));
        $this->actingAs($owner)->get(route('business.show', $store))->assertOk()->assertSee('Bugünkü ciro')->assertSee('Siparişi durdur')->assertDontSee('Yayına hazırlık');
    }

    #[Test]
    public function a_market_has_its_own_panel_with_stock(): void
    {
        $this->post(route('business.register'), $this->account(['type' => 'market', 'business_name' => 'Alsancak Market']))->assertSessionHasNoErrors();
        $store = Store::query()->firstOrFail();
        $this->assertTrue($store->isMarket());
        $this->get(route('business.settings', $store))->assertOk()->assertSee('Manav')->assertDontSee('Kebap');
        $this->put(route('business.update', $store), [
            ...$this->storeDetails(['name' => 'Alsancak Market', 'opening_hours' => null]),
            'hours' => [1 => ['open' => '1', 'from' => '08:00', 'to' => '20:00']],
        ])->assertSessionHasErrors('categories.0');

        $product = $this->product($store, ['name' => 'Hellim', 'unit' => '250 g', 'stock' => 12]);
        $this->get(route('business.products.index', $store))->assertOk()->assertSee('Stoğu güncelle')->assertSee('Ürünler');
        $this->post(route('business.products.stock', [$store, $product]), ['stock' => '-1'])->assertSessionHasErrors('stock');
        $this->post(route('business.products.stock', [$store, $product]), ['stock' => '3'])->assertSessionHasNoErrors();
        $this->assertSame(3, $product->refresh()->getAttribute('stock'));
        $this->assertSame(['Hellim', 'stok 3'], [StoreProduct::runningOut($store)->first()->getAttribute('name'), $product->shortageLabel()]);
        $this->post(route('business.products.stock', [$store, $product]), ['stock' => ''])->assertSessionHasNoErrors();
        $this->assertNull($product->refresh()->getAttribute('stock'));
        $this->assertTrue(StoreProduct::runningOut($store)->isEmpty());

        $restaurant = $this->openStore();
        $dish = $this->product($restaurant, ['is_available' => false]);
        $this->assertSame('Tükendi', $dish->shortageLabel());
        $this->actingAs($this->ownerOf($restaurant))->get(route('business.products.index', $restaurant))->assertOk()->assertSee('Menü')->assertDontSee('Stoğu güncelle');
    }

    #[Test]
    public function a_member_adds_businesses_to_the_same_account(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->get(route('business.index'))->assertOk()->assertSee('Restoran hesabı aç')->assertDontSee('İşletme girişi');
        $this->get(route('dashboard'))->assertRedirect(route('panel.listings.index'));
        $this->get(route('business.register', ['type' => 'market']))->assertOk()->assertDontSee('Şifreyi doğrula');

        foreach (['restaurant' => 'Girne Kebap Evi', 'market' => 'Alsancak Market'] as $type => $name) {
            $this->post(route('business.register'), [
                'type' => $type, 'business_name' => $name, 'phone' => '0392 815 00 00', 'district_id' => $this->village(), 'address' => 'Atatürk Caddesi 12',
            ])->assertSessionHasNoErrors();
        }

        $this->assertSame(2, Store::ownedByUser((int) $member->getKey())->count());
        $this->get(route('business.index'))->assertOk()->assertSee('Girne Kebap Evi')->assertSee('Alsancak Market');
        $this->get(route('dashboard'))->assertRedirect(route('business.index'));
    }

    #[Test]
    public function the_business_sign_in_leads_to_the_control_panel(): void
    {
        $owner = User::factory()->create(['password' => 'gizli-sifre-123']);
        $store = $this->openStore($owner);
        $credentials = ['email' => $owner->getAttribute('email'), 'password' => 'gizli-sifre-123'];

        $this->get(route('business.orders.index', $store))->assertRedirect(route('business.login'));
        $this->get(route('business.login'))->assertOk()->assertSee('value="/business/'.$store->getKey().'/orders"', false);
        $this->post(route('login'), [...$credentials, 'redirect' => '/business/'.$store->getKey().'/orders'])->assertRedirect('/business/'.$store->getKey().'/orders');
        $this->get(route('business.login'))->assertRedirect(route('business.index'));

        $this->post(route('logout'))->assertRedirect('/');
        $this->get(route('panel.index'))->assertRedirect(route('login'));
        $this->get(route('business.login'))->assertOk()->assertSee('value="/business"', false);
        $this->post(route('login'), $credentials)->assertRedirect(route('panel.index'));
        $this->post(route('logout'))->assertRedirect('/');
        $this->post(route('login'), $credentials)->assertRedirect(route('dashboard', absolute: false));
        $this->get(route('dashboard'))->assertRedirect(route('business.index'));
        $this->get(route('business.index'))->assertRedirect(route('business.show', $store));
    }

    #[Test]
    public function the_overview_reports_sales_by_day(): void
    {
        $owner = User::factory()->create();
        $store = $this->openStore($owner);
        $kebab = $this->product($store, ['price' => '300']);
        $this->product($store, ['name' => 'Ayran', 'price' => '100', 'is_available' => false]);

        $this->travelTo(Carbon::parse('2026-12-14 19:00', config('app.timezone')));
        $this->deliver($store, 1);
        $this->travelTo(Carbon::parse('2026-12-21 00:05', config('app.timezone')));
        $store->forceFill(['opening_hours' => OpeningHours::everyDay('00:00', '00:00')->toArray()])->save();
        $this->deliver($store, 2);
        $this->travelTo(Carbon::parse('2026-12-23 18:30', config('app.timezone')));
        $order = $this->deliver($store, 1);
        $order->addReview(4, 'Sıcak geldi.');
        $this->placeOrder($store)->cancel(StoreOrder::ACTOR_STORE, 'Ürün kalmadı');
        $this->placeOrder($store);

        $week = SalesReport::for($store, 7);
        $this->assertSame([7, '2026-12-17', '2026-12-23'], [count($week->days), $week->since()->toDateString(), $week->today()['date']->toDateString()]);
        $this->assertSame([3, 2, 1, 94000], [$week->total('orders'), $week->total('delivered'), $week->total('cancelled'), $week->total('revenue')]);
        $this->assertSame([60000, 34000, 47000], [$week->days[4]['revenue'], $week->today()['revenue'], $week->averageBasket()]);
        $this->assertSame([176, 200, '+%176', '−%5'], [$week->change('revenue'), $week->change('orders'), SalesReport::changeLabel(176), SalesReport::changeLabel(-5)]);
        $this->assertSame(['Adana Kebap', 3], [$week->bestSellers()->first()->name, (int) $week->bestSellers()->first()->quantity]);
        $this->assertSame([0, 20000, 40000, 60000], $week->ticks());

        $month = SalesReport::for($store, 30);
        $this->assertSame([30, 4, null], [count($month->days), $month->total('orders'), $month->change('revenue')]);
        $this->assertSame(7, SalesReport::for($store, 9999)->period);

        $page = $this->actingAs($owner)->get(route('business.show', $store))->assertOk();
        $page->assertSee('940 ₺')->assertSee('+%176')->assertSee('Sıcak geldi.')->assertSee('Tükenen ürünler')->assertSee('Ayran')->assertSee('1 onay bekliyor');
        $this->get(route('business.show', ['store' => $store, 'days' => 30]))->assertOk()->assertSee('1.280 ₺');
        $this->getJson(route('business.show', $store))->assertOk()->assertJsonStructure(['html']);
        $this->get(route('business.reviews', $store))->assertOk()->assertSee('4,0')->assertSee($order->getAttribute('code'));
    }

    #[Test]
    public function waiting_orders_are_counted_on_every_page(): void
    {
        $owner = User::factory()->create();
        [$restaurant, $market] = [$this->openStore($owner), $this->openStore($owner, ['type' => Store::TYPE_MARKET, 'name' => 'Alsancak Market', 'categories' => ['grocery']])];
        $this->placeOrder($restaurant);
        $this->placeOrder($market);
        $this->placeOrder($market);

        $answer = $this->actingAs($owner)->getJson(route('business.navigation', ['store' => $restaurant, 'section' => 'products']))->assertOk()->assertJsonPath('waiting', 3)->json('html');
        $this->assertStringContainsString('Alsancak Market', $answer);
        $this->assertStringContainsString('aria-current="page"', $answer);
        $this->get(route('business.settings', $market))->assertOk()->assertSee('data-order-alert="3"', false);
    }

    #[Test]
    public function past_orders_are_found_by_name_phone_and_number(): void
    {
        $owner = User::factory()->create();
        $store = $this->openStore($owner);
        $first = $this->deliver($store, 1, ['name' => 'Şükrü Işık', 'phone' => '0533 811 22 33']);
        $second = $this->deliver($store, 1, ['name' => 'Ayşe Kaya', 'phone' => '0548 700 10 20']);
        $this->actingAs($owner);

        foreach (['ışık' => $first, 'sukru' => $first, '811 22' => $first, '05487001020' => $second, $second->getAttribute('code') => $second, mb_strtolower($second->getAttribute('code')) => $second] as $term => $match) {
            $other = $match->is($first) ? $second : $first;
            $this->get(route('business.orders.history', ['store' => $store, 'q' => $term]))->assertOk()->assertSee($match->getAttribute('code').'</strong>', false)->assertDontSee($other->getAttribute('code').'</strong>', false);
        }

        $this->get(route('business.orders.history', ['store' => $store, 'q' => '%']))->assertOk()->assertSee('Eşleşen sipariş yok');
    }

    #[Test]
    public function a_control_panel_opens_only_for_its_owner(): void
    {
        $store = $this->openStore();
        $product = $this->product($store);
        $pages = ['business.show', 'business.navigation', 'business.orders.index', 'business.orders.history', 'business.products.index', 'business.products.create', 'business.reviews', 'business.settings'];

        foreach ($pages as $page) {
            $this->get(route($page, $store))->assertRedirect(route('business.login'));
        }

        $this->actingAs($this->ownerOf($this->openStore()));

        foreach ($pages as $page) {
            $this->get(route($page, $store))->assertNotFound();
        }

        $this->post(route('business.submit', $store))->assertNotFound();
        $this->post(route('business.accepting', $store), ['accepting' => 0])->assertNotFound();
        $this->post(route('business.products.stock', [$store, $product]), ['stock' => 1])->assertNotFound();
        $this->assertTrue($store->refresh()->isOpen());
    }

    private function account(array $changes = []): array
    {
        return [
            'type' => 'restaurant',
            'business_name' => 'Girne Kebap Evi',
            'phone' => '0533 811 22 33',
            'district_id' => $this->village(),
            'address' => 'Atatürk Caddesi 12',
            'name' => 'Ali Usta',
            'email' => ' ALI@example.com ',
            'password' => 'gizli-sifre-123',
            'password_confirmation' => 'gizli-sifre-123',
            'terms' => '1',
            ...$changes,
        ];
    }

    private function ownerOf(Store $store): User
    {
        return User::query()->findOrFail($store->getAttribute('user_id'));
    }

    private function deliver(Store $store, int $quantity, array $changes = []): StoreOrder
    {
        $lines = [$this->line($store->products()->first() ?? $this->product($store), $quantity)];
        $order = StoreOrder::place($store, (int) User::factory()->create()->getKey(), $this->delivery($store, $lines, $changes), $lines);
        $order->accept(30);
        $order->dispatchCourier();
        $order->complete();

        return $order->refresh();
    }
}
