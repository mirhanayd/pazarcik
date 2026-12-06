<?php

declare(strict_types=1);

/*
 * KKTC konum verisi: ilçe → köy/belde → (varsa) mahalle.
 *
 * Lefke ilçesinin köy listesi TRNC İstatistik Kurumu 2011 nüfus sayımı tablosundan
 * alındı (citypopulation.de/en/cyprus/north/143__lefke); Denizli ve Erenköy eklendi.
 * Gazimağusa, Güzelyurt, Lapta ve Tatlısu mahalleleri Vikipedi'deki
 * "List of populated places in Northern Cyprus" sayfasından alındı.
 *
 * Diğer ilçelerin köy listeleri başlangıç listesidir: lansmandan önce resmî bir
 * yerleşim listesiyle karşılaştırılıp tamamlanmalı. Admin panelinden (Konumlar)
 * eksik köy ve mahalleler eklenebilir; seeder var olan kayıtları silmez.
 */

return [
    'Lefke' => [
        'villages' => [
            'Lefke', 'Gemikonağı', 'Yedidalga', 'Denizli', 'Bademliköy', 'Bağlıköy', 'Çamlıköy',
            'Cengizköy', 'Doğancı', 'Gaziveren', 'Taşpınar', 'Yeşilırmak', 'Yeşilyurt', 'Erenköy',
        ],
        'neighborhoods' => [],
    ],
    'Güzelyurt' => [
        'villages' => [
            'Güzelyurt', 'Kalkanlı', 'Serhatköy', 'Zümrütköy', 'Akçay', 'Aydınköy', 'Mevlevi',
            'Yayla', 'Gayretköy', 'Şahinler', 'Güneşköy', 'Yuvacık',
        ],
        'neighborhoods' => [
            'Güzelyurt' => ['Aşağı Bostancı', 'İsmetpaşa', 'Lala Mustafa Paşa', 'Piyalepaşa', 'Yukarı Bostancı'],
        ],
    ],
    'Lefkoşa' => [
        'villages' => [
            'Lefkoşa', 'Gönyeli', 'Hamitköy', 'Alayköy', 'Haspolat', 'Kanlıköy', 'Yılmazköy',
            'Değirmenlik', 'Akıncılar', 'Demirhan', 'Minareliköy', 'Meriç', 'Türkeli', 'Gökhan',
            'Yeniceköy', 'Kalavaç',
        ],
        'neighborhoods' => [
            'Lefkoşa' => [
                'Yenişehir', 'Köşklüçiftlik', 'Kumsal', 'Ortaköy', 'Marmara', 'Göçmenköy',
                'Küçük Kaymaklı', 'Taşkınköy', 'Kızılbaş', 'Arabahmet', 'Selimiye', 'Gelibolu', 'Metehan',
            ],
            'Gönyeli' => ['Yenikent'],
        ],
    ],
    'Girne' => [
        'villages' => [
            'Girne', 'Alsancak', 'Lapta', 'Karaoğlanoğlu', 'Çatalköy', 'Ozanköy', 'Beylerbeyi',
            'Karşıyaka', 'Esentepe', 'Dikmen', 'Çamlıbel', 'Karaman', 'Edremit', 'Zeytinlik',
            'Doğanköy', 'Arapköy', 'Bahçeli', 'Ağırdağ', 'Boğazköy', 'Kayalar', 'Sadrazamköy',
            'Geçitköy', 'Tepebaşı', 'Kozanköy',
        ],
        'neighborhoods' => [
            'Girne' => ['Aşağı Girne', 'Yukarı Girne', 'Karakum'],
            'Lapta' => ['Adatepe', 'Başpınar', 'Kocatepe', 'Sakarya', 'Tınaztepe', 'Türk', 'Yavuz'],
        ],
    ],
    'Gazimağusa' => [
        'villages' => [
            'Gazimağusa', 'Akdoğan', 'Geçitkale', 'Beyarmudu', 'Pile', 'Vadili', 'Paşaköy',
            'Mutluyaka', 'Serdarlı', 'Pınarlı', 'Türkmenköy', 'Çayönü', 'İnönü', 'Akova', 'Dörtyol',
            'Yeniboğaziçi', 'Mormenekşe', 'Tatlısu',
        ],
        'neighborhoods' => [
            'Gazimağusa' => [
                'Anadolu', 'Baykal', 'Canbolat', 'Çanakkale', 'Dumlupınar', 'Harika', 'Karakol',
                'Lala Mustafa Paşa', 'Namık Kemal', 'Pertev Paşa', 'Piyale Paşa', 'Sakarya', 'Suriçi',
                'Tuzla', 'Zafer',
            ],
            'Tatlısu' => ['Aktunç', 'Küçükerenköy', 'Yalı'],
        ],
    ],
    'İskele' => [
        'villages' => [
            'İskele', 'Boğaz', 'Bafra', 'Mehmetçik', 'Büyükkonuk', 'Yeni Erenköy', 'Dipkarpaz',
            'Kaplıca', 'Kumyalı', 'Ergazi', 'Topçuköy', 'Ardahan', 'Boltaşlı', 'Sipahi', 'Kantara',
            'Yedikonuk', 'Zeybekköy', 'Turnalar',
        ],
        'neighborhoods' => [],
    ],
];
