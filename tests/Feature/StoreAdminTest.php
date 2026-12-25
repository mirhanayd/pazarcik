<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Modules\Kktc\Database\Seeders\KktcLocationSeeder;
use Modules\Notification\Models\UserNotification;
use Modules\Store\Filament\Admin\Resources\StoreOrderResource\Pages\ListStoreOrders;
use Modules\Store\Filament\Admin\Resources\StoreOrderResource\Pages\ViewStoreOrder;
use Modules\Store\Filament\Admin\Resources\StoreResource\Pages\CreateStore;
use Modules\Store\Filament\Admin\Resources\StoreResource\Pages\EditStore;
use Modules\Store\Filament\Admin\Resources\StoreResource\Pages\ListStores;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreOrder;
use Modules\Store\Notifications\BusinessAccountOpened;
use Modules\User\App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\Concerns\CreatesStores;
use Tests\TestCase;

class StoreAdminTest extends TestCase
{
    use CreatesStores, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
        $this->withHeader('Accept-Language', 'tr');
        $this->seed(KktcLocationSeeder::class);
        $this->travelTo(now()->setTime(12, 0));
        $this->admin = User::factory()->create();
        $this->admin->assignRole(Role::findOrCreate('admin'));
        $this->actingAs($this->admin);
    }

    #[Test]
    public function an_admin_approves_and_suspends_a_business(): void
    {
        $owner = User::factory()->create();
        $store = $this->draftStore($owner);

        $this->get('/admin/stores')->assertOk()->assertSee('Girne Kebap Evi')->assertSee('Kurulumda');
        Livewire::test(EditStore::class, ['record' => $store->getRouteKey()])->assertActionHidden('approve')->assertActionHidden('sendBack');
        $store->updateDetails($this->storeDetails());
        $this->product($store);
        $store->submit();

        $page = Livewire::test(EditStore::class, ['record' => $store->getRouteKey()])
            ->assertActionHidden('suspend')
            ->callAction('sendBack', ['note' => 'Kapak fotoğrafı ekleyin.'])
            ->assertHasNoActionErrors();
        $this->assertTrue($store->refresh()->isDraft());
        $this->assertStringContainsString('Kapak fotoğrafı ekleyin.', (string) UserNotification::query()->where('user_id', $owner->getKey())->value('body'));
        $this->actingAs($owner)->get(route('business.show', $store))->assertOk()->assertSee('Kapak fotoğrafı ekleyin.');
        $this->post(route('business.submit', $store))->assertSessionHasNoErrors();
        $this->assertNull($store->refresh()->getAttribute('review_note'));

        $this->actingAs($this->admin);
        $page = Livewire::test(EditStore::class, ['record' => $store->getRouteKey()])
            ->callAction('approve')
            ->assertActionVisible('suspend');
        $this->assertTrue($store->refresh()->isApproved());

        $page->fillForm(['name' => 'Girne Ocakbaşı', 'minimum_order' => 250])->call('save')->assertHasNoFormErrors();
        $page->callAction('suspend');
        $store->refresh();
        $this->assertSame('Girne Ocakbaşı', $store->getAttribute('name'));
        $this->assertSame(Store::STATUS_SUSPENDED, $store->getAttribute('status'));
        $this->assertSame(3, UserNotification::unreadCountForUser((int) $owner->getKey()));
    }

    #[Test]
    public function an_admin_opens_an_account_for_a_business(): void
    {
        Notification::fake();
        $this->get('/admin/stores/create')->assertOk()->assertSee('Yeni işletme hesabı');
        $form = [
            'type' => 'market', 'name' => 'Alsancak Market', 'phone' => '0392 815 00 00', 'district_id' => $this->village(),
            'address' => 'Atatürk Caddesi 12', 'owner_name' => 'Ayşe Kaya', 'owner_email' => ' Ayse@example.com ',
        ];
        Livewire::test(CreateStore::class)->fillForm([...$form, 'phone' => 'x', 'owner_email' => 'ayse'])->call('create')->assertHasFormErrors(['phone', 'owner_email']);
        $this->assertSame(0, Store::query()->count());

        Livewire::test(CreateStore::class)->fillForm($form)->call('create')->assertHasNoFormErrors()->assertNotified('İşletme hesabı açıldı');
        $store = Store::query()->firstOrFail();
        $owner = User::findByEmail('ayse@example.com');
        $this->assertSame([true, true, 'Ayşe Kaya', 'Girne'], [$store->isMarket(), $store->isDraft(), $owner->getAttribute('name'), $store->getAttribute('city')]);
        $this->assertTrue($store->isOwnedBy((int) $owner->getKey()));

        $link = '';
        Notification::assertSentTo($owner, BusinessAccountOpened::class, static function (BusinessAccountOpened $mail) use ($owner, &$link): bool {
            $message = $mail->toMail($owner);
            $link = $message->actionUrl;

            return $mail->locale === 'tr' && $message->subject === 'İşletme hesabınız açıldı' && str_contains($message->introLines[0], 'Alsancak Market');
        });
        $this->post(route('logout'));
        $this->get($link)->assertOk()->assertSee('ayse@example.com');
        $password = ['password' => 'gizli-sifre-123', 'password_confirmation' => 'gizli-sifre-123'];
        $this->post(route('password.store'), ['token' => basename(parse_url($link, PHP_URL_PATH)), 'email' => 'ayse@example.com', ...$password])->assertSessionHasNoErrors();
        $this->post(route('login'), ['email' => 'ayse@example.com', 'password' => 'gizli-sifre-123', 'redirect' => '/business'])->assertRedirect('/business');
        $this->get('/business')->assertRedirect(route('business.show', $store));

        $this->actingAs($this->admin);
        Livewire::test(CreateStore::class)->fillForm([...$form, 'type' => 'restaurant', 'name' => 'Girne Kebap Evi'])->call('create')->assertHasNoFormErrors();
        $this->assertSame(2, Store::ownedByUser((int) $owner->getKey())->count());
        Notification::assertSentToTimes($owner, BusinessAccountOpened::class, 1);

        $owner->delete();
        Livewire::test(CreateStore::class)->fillForm($form)->call('create')->assertHasFormErrors(['owner_email']);
        $this->assertSame(0, Store::query()->count());
    }

    #[Test]
    public function an_admin_finds_businesses_and_opens_their_control_panel(): void
    {
        $owner = User::factory()->create(['name' => 'Ali Usta', 'email' => 'ali@example.com']);
        $restaurant = $this->openStore($owner);
        $market = $this->openStore(null, ['type' => Store::TYPE_MARKET, 'name' => 'Alsancak Market', 'categories' => ['grocery']]);
        $own = $this->openStore($this->admin, ['name' => 'Yönetici Lokantası']);
        $order = $this->placeOrder($restaurant);
        $order->accept(30);
        $order->dispatchCourier();
        $order->complete();
        $this->placeOrder($restaurant);

        Livewire::test(ListStores::class)
            ->assertCanSeeTableRecords([$restaurant, $market, $own])
            ->assertTableColumnStateSet('orders_count', 2, $restaurant)
            ->assertTableColumnStateSet('revenue', '289,90 ₺', $restaurant)
            ->assertTableColumnStateSet('revenue', '0 ₺', $market)
            ->assertSee('ali@example.com')
            ->assertTableActionVisible('ownControlPanel', $own)
            ->assertTableActionHidden('controlPanel', $own)
            ->assertTableActionHidden('ownControlPanel', $restaurant)
            ->set('activeTab', 'market')
            ->assertCanSeeTableRecords([$market])
            ->assertCanNotSeeTableRecords([$restaurant, $own]);

        Livewire::test(EditStore::class, ['record' => $restaurant->getRouteKey()])
            ->assertSee('2 sipariş · 289,90 ₺')
            ->callAction('controlPanel')
            ->assertRedirect(route('business.show', $restaurant));
        $this->assertAuthenticatedAs($owner);
        $this->get(route('business.show', $restaurant))->assertOk()->assertSee('impersonate-banner', false);
        $this->get(route('filament-impersonate.leave'))->assertRedirect(EditStore::getUrl(['record' => $restaurant]));
        $this->assertAuthenticatedAs($this->admin);
    }

    #[Test]
    public function an_admin_can_cancel_an_order_and_remove_a_review(): void
    {
        $store = $this->openStore();
        $order = $this->placeOrder($store);
        $order->accept(30);

        $this->get('/admin/store-orders')->assertOk()->assertSee($order->getAttribute('code'));
        $foreign = $this->placeOrder($this->openStore());
        Livewire::test(ListStoreOrders::class)
            ->assertCanSeeTableRecords([$order, $foreign])
            ->filterTable('store', $store->getKey())
            ->assertCanSeeTableRecords([$order])
            ->assertCanNotSeeTableRecords([$foreign]);
        Livewire::test(ViewStoreOrder::class, ['record' => $order->getRouteKey()])
            ->assertSee('Adana Kebap')
            ->assertActionHidden('removeReview')
            ->callAction('cancelOrder', ['reason' => 'Şikâyet üzerine'])
            ->assertActionHidden('cancelOrder');
        $order->refresh();
        $this->assertTrue($order->isCancelled());
        $this->assertSame(StoreOrder::ACTOR_ADMIN, $order->getAttribute('cancelled_by'));
        $this->assertSame('Şikâyet üzerine', $order->cancellationLabel(null));

        $delivered = $this->placeOrder($store);
        $delivered->accept(30);
        $delivered->dispatchCourier();
        $delivered->complete();
        $delivered->addReview(1, 'Uygunsuz yorum');
        Livewire::test(ViewStoreOrder::class, ['record' => $delivered->getRouteKey()])->callAction('removeReview');
        $this->assertNull($delivered->refresh()->getAttribute('review'));
        $this->assertSame(1, $delivered->getAttribute('rating'));
    }

    #[Test]
    public function members_cannot_open_the_admin_pages(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/stores')->assertForbidden();
        $this->get('/admin/store-orders')->assertForbidden();
    }
}
