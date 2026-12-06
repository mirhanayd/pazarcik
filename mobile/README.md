# Pazarcık mobil uygulaması

Expo SDK 58, Expo Router ve TypeScript ile yazıldı. Android ve iOS aynı koddan derlenir.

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

## Yayından önce karar verilmesi gerekenler

- **Paket adı**: `app.json` içindeki `com.pazarcik.app`, Play Store'a ilk yüklemeden sonra bir daha değiştirilemez.
- **Simge ve açılış ekranı**: `assets/` klasöründeki dosyalar Expo şablonundan geliyor, marka görselleriyle değiştirilmeli.
- **Alan adı**: `pazarcik.app` geçici bir değer. Gerçek alan adı `app.json` içindeki `intentFilters` alanına ve `eas.json` dosyasına yazılmalı.

## Bilinen eksikler

- Sohbet ekranı yeni mesajları 4 saniyede bir sorgulayarak alıyor. Reverb WebSocket bağlantısı bir sonraki adımda eklenecek.
- Google ve Apple ile giriş henüz uygulamada yok. Web tarafında bu paketler kurulu.
