<?php

declare(strict_types=1);

namespace Tests\Feature;

use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Kktc\Database\Seeders\KktcLocationSeeder;
use Modules\Kktc\Jobs\SendPushNotification;
use Modules\Kktc\Models\DeviceToken;
use Modules\Notification\Models\UserNotification;
use Modules\Site\App\Support\LocalMedia;
use Modules\Store\Events\OrderBroadcast;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreOrder;
use Modules\Store\Models\StoreProduct;
use Modules\Store\Models\StoreSection;
use Modules\Store\Support\Basket;
use Modules\Store\Support\Money;
use Modules\Store\Support\OpeningHours;
use Modules\User\App\Models\Profile;
use Modules\User\App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\Concerns\CreatesStores;
use Tests\TestCase;

class StoreOrderingTest extends TestCase
{
    use CreatesStores, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(LocalMedia::disk());
        Queue::fake();
        $this->withoutVite();
        app()->setLocale('tr');
        config(['kktc.push.enabled' => true]);
        $this->seed(KktcLocationSeeder::class);
        $this->travelTo(Carbon::parse('2026-12-23 18:30', config('app.timezone')));
    }

    #[Test]
    public function a_restaurant_goes_live_after_it_is_approved(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin'));

        $this->actingAs($owner)->get(route('panel.stores.create'))->assertOk();
        $this->post(route('panel.stores.store'), [
            ...$this->storeDetails(['accepts_cash' => '1', 'accepts_card' => null, 'opening_hours' => null]),
            'hours' => [5 => ['open' => '1', 'from' => '18:00', 'to' => '02:00'], 6 => ['from' => '10:00', 'to' => '22:00']],
            'cover' => UploadedFile::fake()->image('kapak.jpg', 1600, 900),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $store = Store::query()->firstOrFail();
        $this->product($store);
        $this->assertSame(['pending', 'girne-kebap-evi', 'Girne'], [$store->getAttribute('status'), $store->getAttribute('slug'), $store->getAttribute('city')]);
        $this->assertSame([5 => ['from' => '18:00', 'to' => '02:00']], $store->hours()->toArray());
        $this->assertNotNull($store->coverUrl());
        $this->assertSame(1, UserNotification::unreadCountForUser((int) $admin->getKey()));
        $this->get(route('stores.restaurants'))->assertOk()->assertDontSee('Girne Kebap Evi');
        $this->actingAs($admin)->get(route('stores.show', $store))->assertNotFound();

        $store->approve();

        $this->get(route('stores.restaurants'))->assertOk()->assertSee('Girne Kebap Evi');
        $this->get(route('stores.markets'))->assertOk()->assertDontSee('Girne Kebap Evi');
        $this->get(route('stores.show', $store))->assertOk()->assertSee('Adana Kebap');
        $this->assertSame(1, UserNotification::unreadCountForUser((int) $owner->getKey()));
    }

    #[Test]
    public function an_order_travels_from_the_cart_to_the_door(): void
    {
        $owner = User::factory()->create();
        $customer = User::factory()->create(['password' => 'gizli-sifre-123']);
        DeviceToken::register((int) $owner->getKey(), 'ExponentPushToken[isletme]', 'android');
        $store = $this->openStore($owner);
        $product = $this->product($store, ['options' => [
            ['name' => 'Porsiyon', 'required' => true, 'max' => 1, 'choices' => [['name' => 'Tek', 'price' => '0'], ['name' => 'Bir buçuk', 'price' => '99,95']]],
        ]]);
        $large = $product->optionGroups()->toArray()[0]['choices'][1]['key'];

        $this->get(route('stores.show', $store))->assertOk()->assertSee('Bir buçuk')->assertSee('+99,95 ₺');
        $this->postJson(route('stores.cart.store', $store), ['product_id' => $product->getKey(), 'quantity' => 1])
            ->assertUnprocessable();
        $this->postJson(route('stores.cart.store', $store), ['product_id' => $product->getKey(), 'quantity' => 1, 'choices' => ['x' => $large]])
            ->assertOk()
            ->assertJsonPath('count', 1);
        $this->get(route('cart.index'))->assertRedirect(route('stores.checkout', $store));
        $this->get(route('stores.checkout', $store))->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $customer->getAttribute('email'), 'password' => 'gizli-sifre-123'])
            ->assertRedirect(route('stores.checkout', $store));

        $page = $this->get(route('stores.checkout', $store))->assertOk()->assertSee('389,85 ₺')->getContent();
        $this->assertStringContainsString('name="total" value="38985"', $page);
        $this->post(route('stores.checkout.store', $store), $this->delivery($store, [$this->line($product, 1, [$large])]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('panel.orders.show', StoreOrder::query()->firstOrFail()));

        $order = StoreOrder::query()->firstOrFail();
        $this->assertSame(['349.85', '40.00', '389.85'], [$order->getAttribute('subtotal'), $order->getAttribute('delivery_fee'), $order->getAttribute('total')]);
        $this->assertSame('Bir buçuk', $order->items->first()->choicesLabel());
        $this->assertSame('0533 811 22 33', Profile::phoneForUser($customer));
        $this->get(route('stores.checkout', $store))->assertRedirect(route('stores.show', $store));
        $this->get(route('panel.orders.show', $order))->assertOk()->assertSee('Onay bekleniyor')->assertSee('18:45');
        Queue::assertPushed(SendPushNotification::class, fn (SendPushNotification $job): bool => $job->title === 'Yeni sipariş' && $job->data['role'] === 'store');

        $this->actingAs($owner)->get(route('panel.stores.orders.index', $store))->assertOk()->assertSee('Mehmet Demir')->assertSee('Zili çalmayın');
        $this->post(route('panel.stores.orders.update', [$store, $order, 'accept']), ['minutes' => 45])->assertSessionHasNoErrors();
        $this->post(route('panel.stores.orders.update', [$store, $order, 'complete']))->assertSessionHasErrors('order');
        $this->post(route('panel.stores.orders.update', [$store, $order, 'dispatch']))->assertSessionHasNoErrors();
        $this->actingAs($customer)->get(route('panel.orders.show', $order))->assertSee('Siparişiniz yolda')->assertSee('Tahmini 19:15');
        $this->actingAs($owner)->post(route('panel.stores.orders.update', [$store, $order, 'complete']))->assertSessionHasNoErrors();

        $this->actingAs($customer)->post(route('panel.orders.review', $order), ['rating' => 4, 'review' => 'Sıcak geldi.'])->assertSessionHasNoErrors();
        $this->post(route('panel.orders.review', $order), ['rating' => 1])->assertSessionHasErrors('rating');
        $this->assertSame(['4.00', 1], [$store->refresh()->getAttribute('rating_average'), $store->getAttribute('rating_count')]);
        $this->get(route('stores.show', $store))->assertSee('Sıcak geldi.')->assertSee('Mehmet D.')->assertDontSee('Mehmet Demir');
        $this->assertSame(3, UserNotification::unreadCountForUser((int) $customer->getKey()));
        $this->actingAs($owner)->get(route('panel.stores.orders.history', $store))->assertOk()->assertSee($order->getAttribute('code'));
    }

    #[Test]
    public function totals_are_exact_and_follow_the_store_rules(): void
    {
        $store = $this->openStore();
        $product = $this->product($store, ['price' => '199.99']);

        $one = Basket::price($store, [$this->line($product)]);
        $three = Basket::price($store, [$this->line($product, 2), $this->line($product)]);
        $many = Basket::price($store, [$this->line($product, 4)]);

        $this->assertSame([19999, 4000, 23999, 1], [$one->subtotal, $one->deliveryFee, $one->total(), $one->missingForMinimum()]);
        $this->assertSame([59997, 4000, 3], [$three->subtotal, $three->deliveryFee, $three->count()]);
        $this->assertSame([79996, 0], [$many->subtotal, $many->deliveryFee]);
        $this->assertFalse($one->isReady());
        $this->assertSame(['1.250,50 ₺', '40 ₺'], [Money::label('1250.50'), Money::label(40)]);
    }

    #[Test]
    public function sending_the_same_request_twice_places_one_order(): void
    {
        Event::fake([OrderBroadcast::class]);
        $customer = User::factory()->create();
        $store = $this->openStore();
        $lines = [$this->line($this->product($store))];
        $details = $this->delivery($store, $lines);

        $first = StoreOrder::place($store, (int) $customer->getKey(), $details, $lines);
        $second = StoreOrder::place($store, (int) $customer->getKey(), $details, $lines);

        $this->assertTrue($first->is($second));
        $this->assertSame(1, StoreOrder::query()->count());
        Event::assertDispatchedTimes(OrderBroadcast::class, 2);
    }

    public static function refusals(): array
    {
        return [
            'closed' => [static fn (self $test, Store $store): array => tap([], static fn () => $test->travelTo(Carbon::parse('2026-12-23 23:00', config('app.timezone')))), 'store_not_open'],
            'paused' => [static fn (self $test, Store $store): array => tap([], static fn () => $store->setAcceptingOrders(false)), 'store_not_open'],
            'suspended' => [static fn (self $test, Store $store): array => tap([], static fn () => $store->suspend()), 'store_not_open'],
            'outside the delivery area' => [static fn (self $test): array => ['district_id' => $test->village('Dipkarpaz')], 'no_delivery_there'],
            'unsupported payment' => [static fn (): array => ['payment_method' => 'card'], 'payment_not_accepted'],
            'outdated total' => [static fn (): array => ['total' => 100], 'total_changed'],
            'sold out' => [static fn (self $test, Store $store, StoreProduct $product): array => tap([], static fn () => $product->setAvailable(false)), 'cart_changed'],
        ];
    }

    #[Test]
    #[DataProvider('refusals')]
    public function an_order_that_cannot_be_served_is_refused(Closure $change, string $message): void
    {
        $store = $this->openStore();
        $product = $this->product($store);
        $lines = [$this->line($product)];
        $details = $this->delivery($store, $lines);

        $this->assertRefused([...$details, ...$change($this, $store, $product)], $store, $lines, $message);
    }

    #[Test]
    public function an_owner_a_hurried_customer_and_a_small_basket_are_refused(): void
    {
        $owner = User::factory()->create();
        $customer = User::factory()->create();
        $store = $this->openStore($owner);
        $lines = [$this->line($this->product($store))];
        $small = [$this->line($this->product($store, ['name' => 'Ayran', 'price' => 25]))];

        $this->assertRefused($this->delivery($store, $lines), $store, $lines, 'own_store', $owner);
        $this->assertRefused($this->delivery($store, []), $store, [], 'cart_empty', $customer);
        $this->assertRefused($this->delivery($store, $small), $store, $small, __('store::messages.minimum_not_met', ['amount' => '175 ₺']), $customer);

        foreach (range(1, (int) config('store.max_open_orders')) as $attempt) {
            StoreOrder::place($store, (int) $customer->getKey(), $this->delivery($store, $lines), $lines);
        }

        $this->assertRefused($this->delivery($store, $lines), $store, $lines, 'too_many_orders', $customer);
    }

    #[Test]
    public function stock_is_taken_by_an_order_and_returned_when_it_is_cancelled(): void
    {
        $customer = User::factory()->create();
        $store = $this->openStore(changes: ['type' => Store::TYPE_MARKET, 'categories' => ['grocery'], 'name' => 'Köy Marketi']);
        $product = $this->product($store, ['name' => 'Hellim', 'price' => 220, 'unit' => '250 g', 'stock' => 3]);
        $lines = [$this->line($product, 2)];

        $order = StoreOrder::place($store, (int) $customer->getKey(), $this->delivery($store, $lines), $lines);
        $this->assertSame(1, $product->refresh()->getAttribute('stock'));
        $this->assertSame(Basket::PROBLEM_STOCK, Basket::price($store, $lines)->lines[0]['problem']);

        $this->actingAs($customer)->post(route('panel.orders.cancel', $order))->assertSessionHasNoErrors();
        $this->assertSame(3, $product->refresh()->getAttribute('stock'));
        $this->post(route('panel.orders.cancel', $order))->assertSessionHasErrors('order');
        $this->assertSame(3, $product->refresh()->getAttribute('stock'));
    }

    #[Test]
    public function an_accepted_order_can_only_be_cancelled_by_the_store(): void
    {
        $owner = User::factory()->create();
        $customer = User::factory()->create();
        $order = $this->placedOrder($customer, $owner);
        $order->accept(30);

        $this->actingAs($customer)->post(route('panel.orders.cancel', $order))->assertSessionHasErrors('order');
        $this->actingAs($owner)->post(route('panel.stores.orders.update', [$order->store, $order, 'cancel']), ['reason' => 'out_of_stock'])->assertSessionHasNoErrors();

        $this->actingAs($customer)->get(route('panel.orders.show', $order))->assertSee('Sipariş iptal edildi')->assertSee('Ürün kalmadı');
        $this->assertSame('Girne Kebap Evi · Ürün kalmadı', UserNotification::query()->where('user_id', $customer->getKey())->latest('id')->value('body'));
    }

    #[Test]
    public function an_order_without_an_answer_expires(): void
    {
        $answered = $this->placedOrder();
        $answered->accept(30);
        $waiting = $this->placedOrder();

        $this->travel((int) config('store.accept_minutes') - 1)->minutes();
        StoreOrder::expireUnanswered();
        $this->assertTrue($waiting->refresh()->isPending());

        $this->travel(2)->minutes();
        StoreOrder::expireUnanswered();
        $this->assertSame(['cancelled', 'system'], [$waiting->refresh()->status(), $waiting->getAttribute('cancelled_by')]);
        $this->assertSame('preparing', $answered->refresh()->status());
    }

    #[Test]
    public function other_people_cannot_reach_a_store_or_an_order(): void
    {
        $order = $this->placedOrder();
        $product = StoreProduct::query()->firstOrFail();
        $foreign = $this->openStore($stranger = User::factory()->create());
        $this->actingAs($stranger);

        $this->get(route('panel.orders.show', $order))->assertNotFound();
        $this->post(route('panel.orders.cancel', $order))->assertNotFound();
        $this->get(route('panel.stores.orders.index', $order->store))->assertNotFound();
        $this->post(route('panel.stores.orders.update', [$foreign, $order, 'accept']), ['minutes' => 30])->assertNotFound();
        $this->put(route('panel.stores.products.update', [$foreign, $product]), ['name' => 'X', 'price' => 1])->assertNotFound();
        $this->put(route('panel.stores.update', $order->store), [])->assertNotFound();
        $this->delete(route('panel.stores.destroy', $order->store))->assertNotFound();
        $this->assertTrue($order->refresh()->isPending());
    }

    #[Test]
    public function a_cancellation_is_worded_for_the_reader(): void
    {
        $customer = User::factory()->create();
        $owner = User::factory()->create();
        $order = $this->placedOrder($customer, $owner);
        $order->cancel(StoreOrder::ACTOR_CUSTOMER);

        $this->actingAs($customer)->get(route('panel.orders.show', $order))->assertSee('Siparişi siz iptal ettiniz.');
        $this->actingAs($owner)->get(route('panel.stores.orders.history', $order->store))
            ->assertSee('Müşteri siparişi iptal etti.')
            ->assertDontSee('Siparişi siz iptal ettiniz.');
    }

    #[Test]
    public function opening_hours_agree_between_the_list_and_the_store_page(): void
    {
        $store = $this->openStore(changes: ['opening_hours' => [
            1 => ['from' => '09:00', 'to' => '17:30'],
            3 => ['from' => '00:00', 'to' => '00:00'],
            5 => ['from' => '18:00', 'to' => '02:00'],
            6 => ['from' => '11:00', 'to' => '02:00'],
            7 => ['from' => '12:00', 'to' => '00:00'],
        ]]);
        $monday = Carbon::parse('2026-12-21 00:00', config('app.timezone'));
        $opened = 0;

        for ($minutes = 0; $minutes < 7 * 24 * 60; $minutes += 30) {
            $this->travelTo($monday->copy()->addMinutes($minutes));
            $this->assertSame($store->isOpen(), Store::query()->openNow()->exists(), now()->toDateTimeString());
            $opened += (int) $store->isOpen();
        }

        $this->assertSame(135, $opened);
        $this->travelTo(Carbon::parse('2026-12-26 01:30', config('app.timezone')));
        $this->assertSame('Açık · kapanış 02:00', $store->availabilityLabel());
        $this->travelTo(Carbon::parse('2026-12-28 18:00', config('app.timezone')));
        $this->assertSame('Kapalı · açılış Çarşamba 00:00', $store->availabilityLabel());
        $this->travelTo(Carbon::parse('2026-12-28 08:00', config('app.timezone')));
        $this->assertSame('Kapalı · açılış 09:00', $store->availabilityLabel());
        $store->forceFill(['opening_hours' => OpeningHours::everyDay('00:00', '00:00')->toArray()])->save();
        $this->assertSame('Açık', $store->availabilityLabel());
    }

    #[Test]
    public function the_menu_is_managed_from_the_panel(): void
    {
        $owner = User::factory()->create();
        $store = $this->openStore($owner);
        $this->actingAs($owner);

        $this->post(route('panel.stores.sections.store', $store), ['name' => 'İçecekler'])->assertSessionHasNoErrors();
        $this->post(route('panel.stores.sections.store', $store), ['name' => 'Kebaplar'])->assertSessionHasNoErrors();
        [$drinks, $kebabs] = StoreSection::query()->orderBy('id')->get()->all();
        $this->post(route('panel.stores.sections.up', [$store, $kebabs]))->assertSessionHasNoErrors();

        $form = [
            'name' => 'Adana Kebap',
            'price' => '249.90',
            'store_section_id' => $kebabs->getKey(),
            'is_available' => '1',
            'photo' => UploadedFile::fake()->image('adana.jpg', 900, 900),
            'options' => [
                ['key' => '', 'name' => 'Ekstra', 'max' => '2', 'choices' => [['name' => 'Közlenmiş biber', 'price' => '15'], ['name' => 'Soğan', 'price' => ''], ['name' => '', 'price' => '']]],
                ['key' => '', 'name' => '', 'max' => '1', 'choices' => [['name' => '', 'price' => '']]],
            ],
        ];
        $this->get(route('panel.stores.products.create', $store))->assertOk();
        $this->post(route('panel.stores.products.store', $store), $form)->assertSessionHasNoErrors()->assertRedirect(route('panel.stores.products.index', $store));

        $product = StoreProduct::query()->firstOrFail();
        $groups = $product->optionGroups()->toArray();
        $this->assertCount(1, $groups);
        $this->assertSame([0, 2, ['Közlenmiş biber', 'Soğan'], ['15.00', '0.00']], [$groups[0]['min'], $groups[0]['max'], array_column($groups[0]['choices'], 'name'), array_column($groups[0]['choices'], 'price')]);
        $this->assertNotNull($product->photoUrl());

        $this->get(route('panel.stores.products.edit', [$store, $product]))->assertOk()->assertSee($groups[0]['key']);
        $this->put(route('panel.stores.products.update', [$store, $product]), [
            ...$form,
            'photo' => null,
            'remove_photo' => '1',
            'options' => [[...$groups[0], 'required' => '1', 'choices' => [[...$groups[0]['choices'][0], 'price' => '20']]]],
        ])->assertSessionHasNoErrors();
        $changed = $product->refresh()->optionGroups()->toArray();
        $this->assertSame([$groups[0]['key'], $groups[0]['choices'][0]['key'], '20.00', 1, 1], [$changed[0]['key'], $changed[0]['choices'][0]['key'], $changed[0]['choices'][0]['price'], $changed[0]['min'], $changed[0]['max']]);
        $this->assertNull($product->photoUrl());

        $this->get(route('panel.stores.products.index', $store))->assertOk()->assertSeeInOrder(['Kebaplar', 'Adana Kebap', 'İçecekler']);
        $this->post(route('panel.stores.products.availability', [$store, $product]), ['available' => 0])->assertSessionHasNoErrors();
        $this->get(route('stores.show', $store))->assertSee('Tükendi');
        $this->get(route('stores.restaurants'))->assertDontSee('Girne Kebap Evi');

        $this->delete(route('panel.stores.sections.destroy', [$store, $kebabs]))->assertSessionHasNoErrors();
        $this->assertNull($product->refresh()->getAttribute('store_section_id'));
        $this->delete(route('panel.stores.products.destroy', [$store, $product]))->assertSessionHasNoErrors();
        $this->assertSoftDeleted($product);
        $this->assertSame([$drinks->getKey()], $store->sections()->pluck('id')->all());
    }

    #[Test]
    public function stores_are_found_by_product_place_and_category_without_turkish_letters(): void
    {
        $kebab = $this->openStore();
        $this->product($kebab, ['name' => 'Şiş Köfte']);
        $fish = $this->openStore(changes: ['name' => 'Balıkçı İsmet', 'categories' => ['fish'], 'delivery_district_ids' => [$this->village('Lapta')]]);
        $this->product($fish, ['name' => 'Çipura']);

        $this->assertStores([$kebab], ['q' => 'sis kofte']);
        $this->assertStores([$fish], ['q' => 'BALIKÇI ismet']);
        $this->assertStores([$fish], ['category' => 'fish']);
        $this->assertStores([$kebab], ['district' => $this->village()]);
        $this->assertStores([$kebab, $fish], ['district' => $this->village('Lapta')]);
        $this->assertStores([], ['q' => '100%']);
    }

    #[Test]
    public function an_order_can_be_repeated(): void
    {
        $customer = User::factory()->create();
        $order = $this->placedOrder($customer);
        $order->accept(30);
        $order->dispatchCourier();
        $order->complete();

        $this->actingAs($customer)->post(route('panel.orders.reorder', $order))->assertRedirect(route('stores.checkout', $order->store));
        $this->get(route('stores.checkout', $order->store))->assertOk()->assertSee('Adana Kebap')->assertSee('Sahil Yolu 5, daire 2');
    }

    #[Test]
    public function closing_an_account_closes_its_stores_and_hides_its_orders(): void
    {
        $owner = User::factory()->create();
        $customer = User::factory()->create();
        $finished = $this->placedOrder($customer, $owner);
        $finished->accept(30);
        $finished->dispatchCourier();
        $finished->complete();
        $running = $this->placedOrder($customer, $owner);
        $running->accept(30);
        $waiting = $this->placedOrder($customer, $owner);

        $customer->closeAccount();

        $this->assertSame('—', $finished->refresh()->getAttribute('customer_phone'));
        $this->assertSame(['cancelled', '—'], [$waiting->refresh()->status(), $waiting->getAttribute('address')]);
        $this->assertSame(['preparing', '0533 811 22 33'], [$running->refresh()->status(), $running->getAttribute('customer_phone')]);
        $running->dispatchCourier();
        $running->complete();
        $this->assertSame('—', $running->refresh()->getAttribute('customer_phone'));

        $open = $this->placedOrder(owner: $owner);
        $owner->closeAccount();

        $this->assertSame(['cancelled', 'İşletme kapandı.'], [$open->refresh()->status(), $open->getAttribute('cancel_reason')]);
        $this->assertSame(0, Store::query()->ownedBy((int) $owner->getKey())->count());
        $this->assertNotNull($open->store);
    }

    #[Test]
    public function a_store_with_open_orders_cannot_be_closed_from_the_panel(): void
    {
        $owner = User::factory()->create();
        $order = $this->placedOrder(owner: $owner);
        $this->actingAs($owner);

        $this->delete(route('panel.stores.destroy', $order->store))->assertSessionHasErrors('store');
        $order->cancel(StoreOrder::ACTOR_STORE);
        $this->delete(route('panel.stores.destroy', $order->store))->assertSessionHasNoErrors()->assertRedirect(route('panel.stores.index'));
        $this->get(route('panel.stores.index'))->assertOk()->assertDontSee('Girne Kebap Evi');
    }

    private function placedOrder(?User $customer = null, ?User $owner = null): StoreOrder
    {
        $existing = $owner !== null ? Store::query()->ownedBy((int) $owner->getKey())->first() : null;

        return $this->placeOrder($existing ?? $this->openStore($owner), $customer);
    }

    private function assertRefused(array $details, Store $store, array $lines, string $message, ?User $customer = null): void
    {
        $before = StoreOrder::query()->count();

        try {
            StoreOrder::place($store, (int) ($customer ?? User::factory()->create())->getKey(), $details, $lines);
            $this->fail('The order was accepted.');
        } catch (ValidationException $exception) {
            $this->assertSame(__(trans()->has('store::messages.'.$message) ? 'store::messages.'.$message : $message), $exception->errors()['cart'][0]);
        }

        $this->assertSame($before, StoreOrder::query()->count());
    }

    private function assertStores(array $expected, array $filters): void
    {
        $this->assertEqualsCanonicalizing(
            array_map(static fn (Store $store): string => (string) $store->getAttribute('name'), $expected),
            Store::browse(Store::TYPE_RESTAURANT, $filters)->pluck('name')->all(),
        );
    }
}
