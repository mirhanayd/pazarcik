<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Kktc\Database\Seeders\KktcLocationSeeder;
use Modules\Notification\Models\UserNotification;
use Modules\Store\Filament\Admin\Resources\StoreOrderResource\Pages\ListStoreOrders;
use Modules\Store\Filament\Admin\Resources\StoreOrderResource\Pages\ViewStoreOrder;
use Modules\Store\Filament\Admin\Resources\StoreResource\Pages\EditStore;
use Modules\Store\Filament\Admin\Resources\StoreResource\Pages\ListStores;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreOrder;
use Modules\User\App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\Concerns\CreatesStores;
use Tests\TestCase;

class StoreAdminTest extends TestCase
{
    use CreatesStores, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('tr');
        $this->seed(KktcLocationSeeder::class);
        $this->travelTo(now()->setTime(12, 0));
        $admin = User::factory()->create();
        $admin->assignRole(Role::findOrCreate('admin'));
        $this->actingAs($admin);
    }

    #[Test]
    public function an_admin_approves_and_suspends_a_business(): void
    {
        $owner = User::factory()->create();
        $store = Store::apply((int) $owner->getKey(), $this->storeDetails());

        $this->get('/admin/stores')->assertOk()->assertSee('Girne Kebap Evi');
        Livewire::test(ListStores::class)->assertCanSeeTableRecords([$store]);
        $page = Livewire::test(EditStore::class, ['record' => $store->getRouteKey()])
            ->assertActionHidden('suspend')
            ->callAction('approve')
            ->assertActionVisible('suspend');
        $this->assertTrue($store->refresh()->isApproved());

        $page->fillForm(['name' => 'Girne Ocakbaşı', 'minimum_order' => 250])->call('save')->assertHasNoFormErrors();
        $page->callAction('suspend');
        $store->refresh();
        $this->assertSame('Girne Ocakbaşı', $store->getAttribute('name'));
        $this->assertSame(Store::STATUS_SUSPENDED, $store->getAttribute('status'));
        $this->assertSame(2, UserNotification::unreadCountForUser((int) $owner->getKey()));
    }

    #[Test]
    public function an_admin_can_cancel_an_order_and_remove_a_review(): void
    {
        $store = $this->openStore();
        $order = $this->placeOrder($store);
        $order->accept(30);

        $this->get('/admin/store-orders')->assertOk()->assertSee($order->getAttribute('code'));
        Livewire::test(ListStoreOrders::class)->assertCanSeeTableRecords([$order]);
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
