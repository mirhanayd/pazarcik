<?php

declare(strict_types=1);

/*
 * Pazarcık başlangıç kategori ağacı. Slug'lar sabit tutulmalı: mobil uygulama ve
 * AI kategori kataloğu bunları kullanıyor. İsimler admin panelinden değiştirilebilir.
 */

return [
    [
        'slug' => 'elektronik', 'name' => 'Elektronik', 'icon' => 'img/category/electronics.png',
        'children' => ['Cep telefonu', 'Bilgisayar ve tablet', 'Oyun konsolu', 'Ses ve görüntü', 'Aksesuar'],
    ],
    [
        'slug' => 'ev-esyasi-mobilya', 'name' => 'Ev eşyası ve mobilya', 'icon' => 'img/category/home_garden.png',
        'children' => ['Mobilya', 'Beyaz eşya', 'Mutfak', 'Dekorasyon', 'Yatak ve tekstil'],
    ],
    [
        'slug' => 'kitap-ders', 'name' => 'Kitap ve ders materyali', 'icon' => 'img/category/education.png',
        'children' => ['Ders kitabı', 'Roman ve hikâye', 'Not ve kırtasiye', 'Laboratuvar malzemesi'],
    ],
    [
        'slug' => 'giyim-aksesuar', 'name' => 'Giyim ve aksesuar', 'icon' => 'img/category/phone.png',
        'children' => ['Kadın', 'Erkek', 'Ayakkabı', 'Çanta ve aksesuar'],
    ],
    [
        'slug' => 'araclar', 'name' => 'Araçlar', 'icon' => 'img/category/car.png',
        'children' => ['Otomobil', 'Motosiklet', 'Scooter', 'Bisiklet', 'Yedek parça'],
    ],
    [
        'slug' => 'kiralik-ev-oda', 'name' => 'Kiralık ev, oda ve ev arkadaşı', 'icon' => 'img/category/home_tools.png',
        'children' => ['Kiralık ev', 'Kiralık oda', 'Ev arkadaşı'],
    ],
    [
        'slug' => 'ders-hizmet', 'name' => 'Özel ders ve hizmetler', 'icon' => 'img/category/education.png',
        'children' => ['Özel ders', 'Taşıma', 'Tamir', 'Diğer hizmetler'],
    ],
    [
        'slug' => 'ucretsiz-bagis', 'name' => 'Ücretsiz / bağış', 'icon' => 'img/category/home_garden.png',
        'children' => [],
    ],
];
