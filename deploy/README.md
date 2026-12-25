# Sunucu ve alan adı

Web sitesi, yönetim paneli ve mobil uygulamanın sunucusu tek bir Ubuntu 24.04 makinede çalışır. Kurulum betiği veritabanını, HTTPS sertifikasını, günlük yedeği ve otomatik güncellemeyi kendisi ayarlar.

Sıra: [`main` dalı](#1-kodu-main-dalına-alın) → [sunucu](#2-sunucuyu-kurun) → [alan adı](#3-alan-adını-bağlayın) → [e-posta](#4-e-postayı-açın) → [açılış](#5-açılıştan-önce)

## 1. Kodu `main` dalına alın

Sunucu kodu `main` dalından alır ve 5 dakikada bir yenilik var mı diye bakar. `main` dalında olmayan bir değişiklik siteye yansımaz.

`main` dalına yazabilen herkes sunucuda istediği kodu çalıştırabilir. GitHub hesabınızda iki adımlı doğrulamayı açın.

## 2. Sunucuyu kurun

| Seçenek | Ücret | Uygun olduğu yer |
|---|---|---|
| Oracle Cloud Always Free | Ücretsiz | Deneme |
| Azure for Students | Öğrenci kredisi | Deneme, okul e-postanız varsa |
| Kiralık sunucu (VPS) | Aylık ücretli | Gerçek işletmeler ve müşteriler |

### Oracle Cloud

1. [oracle.com/cloud/free](https://www.oracle.com/cloud/free/) adresinden hesap açın. Telefon ve kart ister, ücretli hesaba geçmedikçe karttan para çekmez. Sanal ve ön ödemeli kart kabul etmez.
2. Ana bölgeyi (home region) Kıbrıs'a yakın seçin, örneğin Frankfurt ya da Milano. Ücretsiz sunucu yalnızca ana bölgede açılır.
3. Oracle panelinin sağ üstündeki Cloud Shell'i açın ve şu iki komutu sırayla çalıştırın. Betik yönetici e-postanızı ve şifrenizi sorar.

```bash
curl -fsSLO https://raw.githubusercontent.com/mirhanayd/pazarcik/main/deploy/oracle.sh
```

```bash
bash oracle.sh
```

Boş sunucu yoksa betik yaklaşık yarım saat dener. Olmazsa daha sonra yeniden çalıştırın.

Oracle, yedi gün boyunca çok az kullanılan ücretsiz sunucuları [geri alabilir](https://docs.oracle.com/en-us/iaas/Content/FreeTier/resourceref.htm). Bu yüzden gerçek siparişler için kiralık sunucu daha güvenlidir.

### Azure for Students

1. [azure.microsoft.com/free/students](https://azure.microsoft.com/free/students/) adresinden okul e-postanızla kaydolun, kart istemez.
2. [shell.azure.com](https://shell.azure.com) adresini açın, **Bash** seçin ve şu iki komutu sırayla çalıştırın.

```bash
curl -fsSLO https://raw.githubusercontent.com/mirhanayd/pazarcik/main/deploy/azure.sh
```

```bash
bash azure.sh
```

Kredi bitince sunucu durur, kalan krediyi Azure panelinden izleyin.

### Kiralık sunucu

En az 2 çekirdek, 4 GB bellek, 40 GB disk ve Ubuntu 24.04 olsun. TCP 80 ve 443 portları açık olmalı. SSH ile bağlanıp şu iki komutu sırayla çalıştırın:

```bash
sudo git clone https://github.com/mirhanayd/pazarcik.git /opt/pazarcik
```

```bash
sudo ADMIN_EMAIL=siz@ornek.com /opt/pazarcik/deploy/pazarcik install
```

SSH kullanmak istemezseniz [`deploy/cloud-init.sh`](cloud-init.sh) içeriğini e-posta ve şifrenizle doldurup sunucuyu oluştururken "cloud-init" ya da "user data" alanına yapıştırın.

### Kurulum bitince

Site 10-20 dakika sonra IP adresinizden üretilen bir adreste açılır. IP `203.0.113.7` ise adres `https://203-0-113-7.sslip.io`, yönetim paneli de sonuna `/admin` eklenmiş halidir.

1. Giriş bilgileri sunucuda `/root/pazarcik-admin.txt` dosyasındadır. Şifreyi not aldıktan sonra dosyayı silin.
2. Panelde **Profil** sayfasından iki adımlı doğrulamayı açın.
3. Oracle ya da Azure kullandıysanız Cloud Shell'deki `pazarcik-oracle/ssh-key` ya da `pazarcik-azure/ssh-key` dosyasını bilgisayarınıza indirin. Sunucuya yalnızca bu dosyayla bağlanabilirsiniz, kimseyle paylaşmayın.

```bash
ssh -i ssh-key ubuntu@SUNUCU_IP
```

Site açılmadıysa kurulumun nerede olduğuna sunucuda bakın:

```bash
sudo tail -n 50 /var/log/pazarcik.log
```

## 3. Alan adını bağlayın

1. Bir alan adı satın alın. `.com` yılda yaklaşık 11-20 dolar.
2. Satın aldığınız yerin DNS sayfasında eski `A` ve `AAAA` kayıtlarını silip şunları ekleyin:

| Tür | Ad | Değer |
|---|---|---|
| A | `@` | sunucunun IP adresi |
| A | `www` | sunucunun IP adresi |

3. Cloudflare kullanıyorsanız iki kaydı da **DNS only** (gri bulut) yapın. Sertifikayı sunucu kendisi alır.
4. Adres sunucunuzun IP'sini gösterene kadar bekleyin. Birkaç dakikadan bir güne kadar sürebilir:

```bash
nslookup ornek.com
```

5. GitHub'da [`deploy/site.conf`](site.conf) dosyasını açın, `DOMAIN=ornek.com` yazıp `main` dalına kaydedin.

Sunucu yaklaşık 10 dakika içinde yeni adrese geçer ve HTTPS sertifikasını alır. Eski `sslip.io` adresi çalışmayı bırakır. Mobil uygulama da yeni adresle [yeniden derlenmelidir](#8-mobil-uygulama).

## 4. E-postayı açın

Bu adım yapılmadan "Şifremi unuttum" postası kullanıcıya gitmez.

1. Bir SMTP hizmetine kaydolun. [Brevo](https://help.brevo.com/hc/en-us/articles/208580669) günde 300 postaya kadar ücretsizdir.
2. Alan adınızı orada doğrulayın: verdiği DNS kayıtlarını (SPF, DKIM) alan adınıza ekleyin.
3. Hizmetin verdiği bilgileri sunucuda girin. Brevo için:

```bash
sudo pazarcik env MAIL_HOST smtp-relay.brevo.com
```

```bash
sudo pazarcik env MAIL_PORT 587
```

```bash
sudo pazarcik env MAIL_USERNAME SMTP_KULLANICI_ADI
```

```bash
sudo pazarcik env MAIL_PASSWORD SMTP_ANAHTARI
```

```bash
sudo pazarcik env MAIL_MAILER smtp
```

4. Sitede "Şifremi unuttum" ile kendinize bir posta gönderip deneyin.

Postalar `noreply@alanadiniz` adresinden çıkar. Başka bir adres isterseniz panelde **General Settings > Sender Email** alanına yazın.

## 5. Açılıştan önce

- **İletişim:** Panelde **Pages > İletişim** sayfasına e-posta ve telefonunuzu ekleyin, kurulumda boş gelir.
- **Yasal metinler:** Kullanım koşulları ve gizlilik politikası taslaktır. Yayından önce KKTC'de bir avukata okutun.
- **Köy ve mahalle listesi:** Teslimat bölgeleri bu listeden seçilir. **Districts** sayfasından kontrol edin.
- **İşletmeler:** Restoran ve marketler `https://alanadiniz/business` sayfasından hesap açar. Onaya gönderilenler **Yemek ve Market > İşletmeler** sayfasına düşer, **Yayına al** demeden sitede görünmez. Eksik varsa **Düzeltme iste** ile not yazın. **Kontrol Paneli** düğmesi sizi o işletmenin paneline götürür.
- **İşletme adına hesap açma:** Aynı sayfada **İşletme Oluştur** deyin. Sahibine şifresini belirleyeceği bir e-posta gider, bu yüzden önce e-posta hizmetini bağlayın.
- **Bildirimler:** İşletme 15 dakikada yanıt vermezse sipariş iptal olur. Sipariş ekranı kapalıyken işletmeye yalnızca telefon bildirimi haber verir, bu yüzden gerçek siparişten önce [bildirimleri kurun](../mobile/README.md#bildirimler).

## 6. Günlük işler

| Komut | Ne yapar |
|---|---|
| `sudo pazarcik ps` | Çalışan parçaları listeler |
| `sudo pazarcik logs web` | Canlı günlüğü gösterir |
| `sudo pazarcik update` | 5 dakikayı beklemeden günceller |
| `sudo pazarcik admin siz@ornek.com` | Yönetici ekler ya da yeni şifre verir |
| `sudo pazarcik report` | Durum raporu yazar |
| `sudo pazarcik env OPENAI_API_KEY ANAHTAR` | İlan yazma yardımcısını açar, isteğe bağlı |

Raporun tamamı sunucuda `/var/lib/pazarcik/STATUS.md` dosyasındadır. Kurulumda yazma izni olan bir GitHub anahtarı verdiyseniz rapor saatte bir `ops-status` dalına da gönderilir. Günlüklerde müşteri bilgisi olabileceği için herkese açık depoya yalnızca özet gider.

### Depoyu gizli yaparsanız

Sunucunun güncelleme alabilmesi için okuma izni gerekir. GitHub'da yalnızca bu depo için **Contents: Read-only** izinli bir anahtar oluşturup sunucuda şunu çalıştırın:

```bash
sudo git -C /opt/pazarcik remote set-url origin https://mirhanayd:ANAHTAR@github.com/mirhanayd/pazarcik.git
```

Kuruluma yeni başlıyorsanız anahtarı betiğe verin: `GITHUB_TOKEN=ANAHTAR bash oracle.sh`

## 7. Yedekler

Veritabanı her gün `/var/backups/pazarcik` klasörüne yedeklenir, yedekler 14 gün saklanır. Bu klasör aynı sunucudadır ve fotoğrafları içermez, bu yüzden düzenli olarak bilgisayarınıza da alın.

Sunucuda fotoğrafları paketleyin:

```bash
sudo docker run --rm -v pazarcik_storage:/data:ro -v /var/backups/pazarcik:/backups postgres:16-alpine tar czf /backups/fotograflar.tar.gz -C /data .
```

Kendi bilgisayarınızda indirin:

```bash
scp -i ssh-key "ubuntu@SUNUCU_IP:/var/backups/pazarcik/*" .
```

Yedeklerde müşterilerin adı, telefonu ve adresi vardır. Herkese açık bir yere koymayın.

### Geri yükleme

Bu işlem şu anki veritabanını siler ve yerine yedeği koyar. `YEDEK` yerine dosya adını yazın, komutları sırayla çalıştırın:

```bash
sudo pazarcik compose stop web queue scheduler reverb backup
```

```bash
sudo pazarcik compose exec -T db dropdb -U pazarcik --force pazarcik
```

```bash
sudo pazarcik compose exec -T db createdb -U pazarcik pazarcik
```

```bash
gunzip -c /var/backups/pazarcik/YEDEK.sql.gz | sudo pazarcik compose exec -T db psql -q -U pazarcik -d pazarcik
```

```bash
sudo pazarcik update
```

## 8. Mobil uygulama

1. [expo.dev](https://expo.dev) hesabınızda bir erişim anahtarı (access token) oluşturun.
2. GitHub'da depo ayarlarından **Secrets and variables > Actions** sayfasına `EXPO_TOKEN` adıyla ekleyin.
3. `deploy/site.conf` her değiştiğinde oradaki alan adıyla bir APK derlenir ve deponun **Releases** sayfasına konur. Elle başlatmak için **Actions > Android APK > Run workflow**.

Bildirimler ve Play Store için: [mobile/README.md](../mobile/README.md)
