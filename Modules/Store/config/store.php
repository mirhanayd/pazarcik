<?php

declare(strict_types=1);

return [
    'currency' => 'TRY',

    'accept_minutes' => (int) env('STORE_ACCEPT_MINUTES', 15),

    'max_open_orders' => (int) env('STORE_MAX_OPEN_ORDERS', 3),

    'max_lines' => 60,

    'max_quantity' => 50,

    'max_categories' => 3,

    'max_option_groups' => 8,

    'max_choices' => 25,

    'low_stock' => 5,

    'preparation_minutes' => [15, 20, 30, 45, 60, 90],

    'categories' => [
        'restaurant' => [
            'kebab', 'pide', 'doner', 'burger', 'pizza', 'chicken', 'fish',
            'cypriot', 'homemade', 'world', 'breakfast', 'dessert', 'coffee',
        ],
        'market' => [
            'grocery', 'greengrocer', 'butcher', 'bakery', 'water', 'nuts', 'household', 'pet',
        ],
    ],
];
