<?php

declare(strict_types=1);

namespace Modules\Store\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Kktc\Support\KktcLocations;
use Modules\Store\Models\Store;
use Modules\Store\Models\StoreProduct;
use Modules\Store\Models\StoreSection;
use Modules\Store\Support\OpeningHours;
use Modules\User\App\Models\User;

class StoreDemoSeeder extends Seeder
{
    public function run(): void
    {
        $owners = User::query()->orderBy('id')->limit(4)->pluck('id')->all();
        $districts = KktcLocations::adminDistrictOptions();

        if ($owners === [] || $districts === [] || Store::query()->exists()) {
            return;
        }

        foreach ($this->stores() as $index => $details) {
            $villages = array_keys($districts[$details['city']] ?? reset($districts));
            $business = [
                'phone' => '0392 000 00 0'.$index,
                'district_id' => $villages[0],
                'address' => 'Örnek Sokak '.($index + 1),
                'delivery_district_ids' => $villages,
                'delivery_minutes' => 40,
                'accepts_cash' => true,
                'accepts_card' => $index % 2 === 0,
                'opening_hours' => OpeningHours::everyDay(...$details['hours'])->toArray(),
                ...$details['store'],
            ];
            $store = Store::open((int) $owners[$index % count($owners)], $business);
            $store->updateDetails($business);
            $store->approve();

            foreach ($details['menu'] as $name => $products) {
                $section = StoreSection::addTo($store, $name);

                foreach ($products as $product) {
                    StoreProduct::publish($store, ['store_section_id' => $section->getKey(), 'is_available' => true, ...$product]);
                }
            }
        }
    }

    private function stores(): array
    {
        $portion = ['name' => 'Porsiyon', 'required' => true, 'max' => 1, 'choices' => [
            ['name' => 'Tek', 'price' => 0],
            ['name' => 'Bir buçuk', 'price' => 120],
        ]];
        $extras = ['name' => 'Ekstra malzeme', 'max' => 3, 'choices' => [
            ['name' => 'Hellim', 'price' => 40],
            ['name' => 'Mantar', 'price' => 25],
            ['name' => 'Zeytin', 'price' => 20],
            ['name' => 'Acı biber', 'price' => 0],
        ]];

        return [
            [
                'city' => 'Girne',
                'hours' => ['00:00', '00:00'],
                'store' => ['type' => Store::TYPE_RESTAURANT, 'name' => 'Demo Ocakbaşı', 'description' => 'Odun ateşinde kebap, taş fırında lahmacun.', 'categories' => ['kebab', 'pide'], 'minimum_order' => 250, 'delivery_fee' => 40, 'free_delivery_over' => 800],
                'menu' => [
                    'Kebaplar' => [
                        ['name' => 'Şeftali Kebabı', 'description' => 'Kıbrıs usulü, közlenmiş domates ve biberle.', 'price' => 320, 'options' => [$portion]],
                        ['name' => 'Adana Kebap', 'description' => 'Acılı, lavaş ve salatayla.', 'price' => 310, 'options' => [$portion]],
                        ['name' => 'Tavuk Şiş', 'price' => 280, 'options' => [$portion]],
                    ],
                    'Fırın' => [
                        ['name' => 'Lahmacun', 'price' => 90],
                        ['name' => 'Kaşarlı Pide', 'price' => 210, 'options' => [$extras]],
                    ],
                    'İçecekler' => [
                        ['name' => 'Ayran', 'price' => 35],
                        ['name' => 'Şalgam', 'price' => 45],
                    ],
                ],
            ],
            [
                'city' => 'Gazimağusa',
                'hours' => ['11:00', '02:00'],
                'store' => ['type' => Store::TYPE_RESTAURANT, 'name' => 'Demo Pizza', 'description' => 'İnce hamur, günlük mayalanır.', 'categories' => ['pizza', 'burger'], 'minimum_order' => 200, 'delivery_fee' => 0, 'delivery_minutes' => 30],
                'menu' => [
                    'Pizza' => [
                        ['name' => 'Margarita', 'description' => 'Domates, mozzarella, fesleğen.', 'price' => 260, 'options' => [
                            ['name' => 'Boy', 'required' => true, 'max' => 1, 'choices' => [['name' => 'Orta', 'price' => 0], ['name' => 'Büyük', 'price' => 90]]],
                            $extras,
                        ]],
                        ['name' => 'Karışık', 'description' => 'Sucuk, mantar, biber, zeytin.', 'price' => 320, 'options' => [$extras]],
                    ],
                    'İçecekler' => [['name' => 'Kola', 'price' => 60], ['name' => 'Su', 'price' => 20]],
                ],
            ],
            [
                'city' => 'Lefkoşa',
                'hours' => ['07:00', '13:00'],
                'store' => ['type' => Store::TYPE_RESTAURANT, 'name' => 'Demo Kahvaltı', 'categories' => ['breakfast', 'cypriot'], 'minimum_order' => 150, 'delivery_fee' => 30],
                'menu' => [
                    'Kahvaltı' => [
                        ['name' => 'Serpme Kahvaltı', 'description' => 'İki kişilik, hellim ve çakıstesle.', 'price' => 690],
                        ['name' => 'Pilavuna', 'price' => 85],
                    ],
                ],
            ],
            [
                'city' => 'Girne',
                'hours' => ['00:00', '00:00'],
                'store' => ['type' => Store::TYPE_MARKET, 'name' => 'Demo Market', 'description' => 'Manav, süt ürünleri ve temel gıda.', 'categories' => ['grocery', 'greengrocer'], 'minimum_order' => 300, 'delivery_fee' => 50, 'free_delivery_over' => 1000, 'delivery_minutes' => 60],
                'menu' => [
                    'Meyve ve sebze' => [
                        ['name' => 'Domates', 'price' => 65, 'unit' => 'kg', 'stock' => 40],
                        ['name' => 'Mandalina', 'price' => 45, 'unit' => 'kg', 'stock' => 60],
                        ['name' => 'Patates', 'price' => 38.5, 'unit' => 'kg'],
                    ],
                    'Süt ve kahvaltılık' => [
                        ['name' => 'Hellim', 'price' => 219.9, 'unit' => '250 g', 'stock' => 12],
                        ['name' => 'Günlük Süt', 'price' => 62.5, 'unit' => '1 L', 'stock' => 24],
                        ['name' => 'Yumurta', 'price' => 145, 'unit' => '15’li', 'stock' => 0],
                    ],
                    'Temel gıda' => [
                        ['name' => 'Bulgur', 'price' => 78, 'unit' => '1 kg'],
                        ['name' => 'Zeytinyağı', 'price' => 495, 'unit' => '1 L', 'stock' => 8],
                    ],
                ],
            ],
        ];
    }
}
