<?php

declare(strict_types=1);

namespace Modules\Store\Support;

use App\Support\UserDirectory;
use Modules\Kktc\Support\PushNotifier;
use Modules\Notification\Models\UserNotification;
use Modules\Store\Events\OrderBroadcast;
use Modules\Store\Events\StoreOrderChanged;
use Modules\Store\Events\StoreStatusChanged;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreOrder;

final class StoreNotifier
{
    public static function orderChanged(StoreOrderChanged $event): void
    {
        $order = $event->order->loadMissing('store');
        $toStore = $order->isPending() || ($order->isCancelled() && $order->getAttribute('cancelled_by') !== StoreOrder::ACTOR_STORE);
        $toCustomer = ! $order->isPending() && $order->getAttribute('cancelled_by') !== StoreOrder::ACTOR_CUSTOMER;

        if ($toStore) {
            self::tellOwner($order);
        }

        if ($toCustomer) {
            self::tellCustomer($order);
        }

        self::broadcast($order, (int) $order->getAttribute('user_id'), 'customer');
        self::broadcast($order, (int) $order->store->getAttribute('user_id'), 'store');
    }

    public static function storeStatusChanged(StoreStatusChanged $event): void
    {
        $store = $event->store;

        if ($store->isPending()) {
            self::tellAdmins($store);

            return;
        }

        $key = 'store_'.$store->getAttribute('status');
        self::send(
            (int) $store->getAttribute('user_id'),
            __('store::messages.notify_'.$key.'_title', [], (string) $store->getAttribute('locale')),
            implode(' · ', array_filter([$store->getAttribute('name'), $store->getAttribute('review_note')])),
            route('business.show', $store),
            ['type' => 'store', 'store_id' => (int) $store->getKey()],
        );
    }

    private static function tellOwner(StoreOrder $order): void
    {
        $locale = (string) $order->store->getAttribute('locale');

        self::send(
            (int) $order->store->getAttribute('user_id'),
            __('store::messages.notify_owner_'.$order->status(), [], $locale),
            implode(' · ', [$order->getAttribute('code'), $order->money('total'), $order->placeLabel()]),
            route('business.orders.index', $order->store),
            ['type' => 'order', 'role' => 'store', 'code' => (string) $order->getAttribute('code'), 'store_id' => (int) $order->store->getKey()],
        );
    }

    private static function tellCustomer(StoreOrder $order): void
    {
        $locale = (string) $order->getAttribute('locale');
        $detail = match ($order->status()) {
            StoreOrder::STATUS_PREPARING => __('store::messages.notify_minutes', ['minutes' => (int) $order->getAttribute('estimated_minutes')], $locale),
            StoreOrder::STATUS_CANCELLED => (string) $order->getAttribute('cancel_reason'),
            default => (string) $order->getAttribute('code'),
        };

        self::send(
            (int) $order->getAttribute('user_id'),
            __('store::messages.notify_customer_'.$order->status(), [], $locale),
            implode(' · ', array_filter([(string) $order->store->getAttribute('name'), $detail])),
            route('panel.orders.show', $order),
            ['type' => 'order', 'role' => 'customer', 'code' => (string) $order->getAttribute('code')],
        );
    }

    private static function tellAdmins(Store $store): void
    {
        foreach (UserDirectory::adminIds() as $adminId) {
            UserNotification::publish(
                $adminId,
                UserNotification::TYPE_ORDER,
                __('store::messages.notify_admin_title', [], (string) config('app.locale')),
                (string) $store->getAttribute('name'),
                url('/admin/stores/'.$store->getKey().'/edit'),
            );
        }
    }

    private static function send(int $userId, string $title, string $body, string $url, array $data): void
    {
        UserNotification::publish($userId, UserNotification::TYPE_ORDER, $title, $body, $url);
        PushNotifier::toUser($userId, $title, $body, $data);
    }

    private static function broadcast(StoreOrder $order, int $userId, string $role): void
    {
        rescue(static fn () => OrderBroadcast::dispatch($userId, [
            'code' => (string) $order->getAttribute('code'),
            'status' => $order->status(),
            'store_id' => (int) $order->getAttribute('store_id'),
            'role' => $role,
        ]));
    }
}
