<?php

declare(strict_types=1);

namespace Modules\Kktc\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Page\Models\Page;

class KktcPageSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->records() as $record) {
            Page::query()->updateOrCreate(
                ['slug' => $record['slug']],
                $record + ['is_published' => true],
            );
        }
    }

    private function records(): array
    {
        $contact = trim((string) config('kktc.contact_email', ''));

        return [
            [
                'slug' => 'about',
                'title' => 'Hakkımızda',
                'excerpt' => 'Lefke kampüsünde başlayan, KKTC geneline yayılan yerel pazar.',
                'placement' => Page::PLACEMENT_FOOTER,
                'sort_order' => 1,
                'meta_description' => 'Pazarcık, KKTC için al-sat, yemek siparişi ve market uygulaması.',
                'body' => "Pazarcık nedir\nPazarcık, Lefke'de öğrenciler için başladı. Kullanmadığın eşyayı birkaç dakikada satışa koyabilir, aradığını yakınında bulabilirsin.\n\nYemek ve market\nBölgendeki restoranlardan yemek, marketlerden alışveriş sipariş edebilirsin. Siparişi işletme hazırlar ve kapına getirir.\n\nNeden yerel\nİlanlar ilçe, köy ve mahalleye göre listelenir. Alıcı ile satıcı aynı bölgede buluşur, kargoya gerek kalmaz.\n\nTopluluk\nHer ilanı topluluğun gerçek bir üyesi verir. Şüpheli bir ilan görürsen bildir düğmesiyle bize ilet.",
            ],
            [
                'slug' => 'how-it-works',
                'title' => 'Nasıl çalışır',
                'excerpt' => 'İlan ver, sipariş et, işletmeni ekle.',
                'placement' => Page::PLACEMENT_HELP,
                'sort_order' => 1,
                'meta_description' => 'Pazarcık üzerinde alım satım, yemek ve market siparişi.',
                'body' => "İlanını ver\nFotoğraf çek, başlığı ve açıklamayı yaz, fiyatı belirle. Doğru kategoriyi ve köyü seçersen alıcı seni daha kolay bulur.\n\nAlıcıyla konuş\nAlıcılar sana mesaj yazar ya da teklif gönderir. Yazışmaların Pazarcık içinde kalır.\n\nAnlaş ve teslim et\nFiyatta anlaşınca kalabalık bir yerde buluşun. Satış bitince ilanı satıldı olarak işaretle.\n\nYemek ya da market siparişi ver\nTeslimat yerini seç, sepetini doldur ve siparişi gönder. İşletme onaylayınca durumunu anlık izlersin, ödemeyi kapıda yaparsın.\n\nİşletmeni ekle\nRestoranın ya da marketin varsa panelden başvur. Onaydan sonra siparişler doğrudan ekranına düşer.",
            ],
            [
                'slug' => 'safety-tips',
                'title' => 'Güvenlik ipuçları',
                'excerpt' => 'Her alışverişte işine yarayacak birkaç kural.',
                'placement' => Page::PLACEMENT_HELP,
                'sort_order' => 2,
                'meta_description' => 'Pazarcık üzerinde güvenli alım satım için ipuçları.',
                'body' => "Kapora gönderme\nGörmediğin bir ürün için kapora, havale ya da hediye kartı gönderme.\n\nKalabalık bir yerde buluş\nTeslimatı kampüste, bir kafede ya da çarşıda yap. Değerli ürünlerde yanına bir arkadaşını al.\n\nÖdemeden önce kontrol et\nÜrünü dikkatle incele, elektronik eşyayı çalıştırıp dene.\n\nYazışmayı uygulamada tut\nSeni dışarıdaki bir bağlantıya yönlendiren, kurye ya da doğrulama kodu isteyen mesajlara dikkat et.\n\nŞüpheli bir şey görürsen bildir\nİlan ya da kullanıcı sayfasındaki bildir düğmesini kullan. Aynı ilanı üç farklı kişi bildirirse ilan yayından kalkar ve incelenir.",
            ],
            [
                'slug' => 'terms',
                'title' => 'Kullanım koşulları',
                'excerpt' => 'Pazarcık\'ı kullanırken geçerli kurallar.',
                'placement' => Page::PLACEMENT_LEGAL,
                'sort_order' => 1,
                'meta_description' => 'Pazarcık kullanım koşulları.',
                'body' => "Pazarcık'ı kullanmak\nHesap açarak doğru bilgilerle ilan vermeyi ve diğer üyelere saygılı davranmayı kabul edersin. Pazarcık alıcı ile satıcıyı buluşturur, satışın tarafı değildir.\n\nYemek ve market siparişi\nSiparişi işletme onaylar, hazırlar ve teslim eder. Ürünün içeriği, fiyatı ve teslimatı işletmenin sorumluluğundadır. İşletme onaylayana kadar siparişini iptal edebilirsin. Verdiği siparişi sürekli teslim almayan hesaplar kapatılabilir.\n\nİşletmeler\nİşletme ekleyen kişi bilgilerin doğruluğundan, gerekli izinlerden, gıda güvenliğinden ve vergilerden sorumludur. Fiyatlar vergiler dahil yazılır. Yaş sınırı olan ürünlerde yasal kurallara uymak işletmenin görevidir.\n\nYasak ilanlar\nSilah, sahte ürün, uyuşturucu, ilaç, canlı hayvan, çalıntı mal ve yasa dışı her türlü ürün ya da hizmet ilan edilemez. Bu kural işletmelerin ürünleri için de geçerlidir.\n\nHesabın sorumluluğu\nHesabında yapılan işlemlerden sen sorumlusun. Şifreni kimseyle paylaşma.\n\nİçerik\nYüklediğin fotoğraflar ve yazılar sana aittir. Bunları Pazarcık'ta gösterme iznini bize verirsin.\n\nHesabın kapatılması\nBu koşullara uymayan ya da diğer üyeleri riske atan hesapları askıya alabilir veya kapatabiliriz. Hesabını istediğin zaman profil sayfasından silebilirsin.",
            ],
            [
                'slug' => 'privacy',
                'title' => 'Gizlilik politikası',
                'excerpt' => 'Hangi bilgileri neden sakladığımız.',
                'placement' => Page::PLACEMENT_LEGAL,
                'sort_order' => 2,
                'meta_description' => 'Pazarcık kişisel verileri nasıl işler.',
                'body' => "Sakladığımız bilgiler\nHesap bilgilerini, ilanlarını, siparişlerini ve Pazarcık içindeki mesajlarını saklarız.\n\nNe için kullanıyoruz\nİlanlarını alıcılara göstermek, siparişini işletmeye iletmek, mesajlaşmayı sağlamak ve platformu dolandırıcılığa karşı korumak için.\n\nSipariş bilgileri\nSipariş verirken yazdığın ad, telefon ve adres yalnızca siparişi hazırlayan işletmeyle paylaşılır. Hesabını kapattığında bu bilgiler siparişlerinden silinir.\n\nFotoğraflar\nYüklediğin fotoğrafların içindeki konum ve cihaz bilgileri yükleme sırasında silinir.\n\nPaylaşım\nKişisel verilerini satmayız.\n\nHakların\nProfilini düzenleyebilir, ilanlarını silebilir ya da hesabını tamamen kapatabilirsin.",
            ],
            [
                'slug' => 'contact',
                'title' => 'İletişim',
                'excerpt' => 'Bize ulaşmanın yolları.',
                'placement' => Page::PLACEMENT_FOOTER,
                'sort_order' => 2,
                'meta_description' => 'Pazarcık ekibiyle iletişim.',
                'body' => $contact !== ''
                    ? "Destek\nBir sorun yaşarsan ya da önerin olursa {$contact} adresine yaz.\n\nBildirim\nİlanları ve kullanıcıları sayfalarındaki bildir düğmesiyle doğrudan bildirebilirsin."
                    : "Bildirim\nİlanları ve kullanıcıları sayfalarındaki bildir düğmesiyle doğrudan bildirebilirsin. Ekibimiz her bildirimi inceler.",
            ],
        ];
    }
}
