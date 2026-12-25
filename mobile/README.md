# Pazarcık mobil uygulaması

Expo SDK 58, Expo Router ve TypeScript ile yazıldı. Android ve iOS aynı koddan derlenir.

Ana sayfada üç bölüm var: Al-Sat, Yemek ve Market. Müşteri siparişlerini **Profil > Siparişlerim**, işletme sahibi gelen siparişleri **Profil > İşletmelerim** altında görür. İşletme sahibi uygulamadan restoran ya da market hesabı açar, satış özetini ve geçmiş siparişleri görür, siparişi onaylar, yola çıkarır, ürünü tükendi olarak işaretler, market stokunu günceller ve sipariş alımını durdurur. Menü, fiyat, fotoğraf ve çalışma saatleri web'deki Kontrol Paneli'nde düzenlenir; uygulama oraya bağlantı verir ve tarayıcıda aynı e-posta ile şifre istenir.

## Geliştirme

```bash
cd mobile
npm install
EXPO_PUBLIC_API_URL=http://<bilgisayarınızın-yerel-IP'si>:8000 npx expo start
```

Laravel sunucusunu `php artisan serve --host=0.0.0.0` ile başlatın, telefonda Expo Go yerine development build kullanın:
`npx eas-cli@latest build --profile development --platform android`.

Kontroller: `npm run typecheck` ve `npm run lint`.

## APK almak

1. `npx eas-cli@latest login` (ücretsiz Expo hesabı)
2. `npx eas-cli@latest init`: projeyi Expo'ya bağlar ve `app.json` içindeki `extra.eas.projectId` alanını doldurur. Push bildirimleri bu kimlik olmadan çalışmaz.
3. `eas.json` içindeki `preview` profilinde `EXPO_PUBLIC_API_URL` değerini canlı sunucu adresiyle değiştirin.
4. `npm run build:apk`: derleme Expo'nun bulut sunucularında yapılır, bitince APK'nın indirme linki verilir.

Play Store için `npm run build:aab` komutuyla AAB alınır.

## Bildirimler

Sunucu bildirimleri Expo üzerinden gönderir. Yeni siparişler Android'de sesli ve titreşimli `orders` ("Siparişler") kanalından, geri kalanlar `default` kanalından gelir. Çalışması için:

1. `app.json` içindeki `extra.eas.projectId` dolu olmalı (yukarıdaki 2. adım).
2. Android için [Firebase](https://console.firebase.google.com) projesi açın, `com.pazarcik.app` paket adıyla bir Android uygulaması ekleyin. İndirdiğiniz `google-services.json` dosyasını `mobile/` klasörüne koyup `app.json` içinde `android.googleServicesFile` alanına yolunu yazın.
3. Firebase'de bir hizmet hesabı anahtarı oluşturup `npx eas-cli@latest credentials` ile Expo'ya yükleyin. Ayrıntılar: [FCM kimlik bilgileri](https://docs.expo.dev/push-notifications/fcm-credentials/). Bu anahtarı depoya eklemeyin.
4. Yeni bir APK alın ve gerçek bir telefonda deneyin.

Bildirim kurulmadan da yeni siparişler uygulama ya da web paneli açıkken anında görünür. Yanıtlanmayan sipariş süresi dolunca iptal olduğu için işletmelere açılmadan önce bildirimleri kurun.

## Yayından önce karar verilmesi gerekenler

- **Paket adı**: `app.json` içindeki `com.pazarcik.app`, Play Store'a ilk yüklemeden sonra bir daha değiştirilemez.
- **Simge ve açılış ekranı**: `assets/` klasöründeki dosyalar Expo şablonundan geliyor, marka görselleriyle değiştirilmeli.
- **Alan adı**: `pazarcik.app` geçici bir değer. Gerçek alan adı `app.json` içindeki `intentFilters` alanına ve `eas.json` dosyasına yazılmalı.

## Bilinen eksikler

- Yeni mesajlar Reverb üzerinden anında gelir; Reverb ayarlanmamışsa sohbet 10 saniyede bir yenilenir.
- Google ve Apple ile giriş henüz uygulamada yok. Web tarafında bu paketler kurulu.
