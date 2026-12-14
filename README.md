# KentKılavuz

Manisa için akıllı şehir ihbar sistemi. Vatandaş sokağındaki sorunu fotoğrafı ve haritadaki konumuyla bildirir, belediye ihbarı ilgili ekibe yönlendirir, saha ekibi işi kanıt fotoğrafıyla kapatır ve vatandaş ihbarın durumunu takip numarasıyla izler.

BİL 2119 İnternet Programcılığı 2 dersi projesi - PHP, MySQL, HTML, CSS (harita için Leaflet.js, grafikler için Chart.js).

## Kurulum

1. WAMP'ı başlatın, simge yeşil olsun.
2. Proje klasörünü `C:\wamp64\www\kentkilavuz` olarak kopyalayın.
3. Tarayıcıda `http://localhost/kentkilavuz/` adresini açın.
4. Veritabanı ilk açılışta kendiliğinden kurulur. Bağlantı ayarları `config/ayarlar.php` içindedir.

Notlar:
- Harita ve grafikler için internet bağlantısı gerekir.
- Klasör adı `kentkilavuz` değilse `.htaccess` içindeki 404 sayfası yolunu değiştirin.
- Veritabanını sıfırlamak için phpMyAdmin'den `kent_kilavuz` veritabanını silip sayfayı yenileyin.

## Test hesapları

| Rol | E-posta | Parola |
|---|---|---|
| Yönetici | admin@kentkilavuz.com | admin123 |
| Operatör | operator@kentkilavuz.com | operator123 |
| Saha Şefi | saha@kentkilavuz.com | saha123 |
| Saha Şefi | saha2@kentkilavuz.com | saha123 |
| Vatandaş | murat@ornek.com | vatandas123 |
| Vatandaş | ayse@ornek.com | vatandas123 |

## Modül sorumluları

| Modül | Sayfalar | Sorumlu |
|---|---|---|
| M1. İhbar bildirimi ve takibi | ihbar_olustur, ihbar_detay, ihbar_sil | Fadime ERSÖZ |
| M2. Harita ve konum doğrulama | harita, konum seçici | Yasin Kerem UZUN |
| M3. Destek ve yorumlar | destek_ver, yorum_ekle, yorum_sil | Yağmur Sena YILMAZ |
| M4. Mahallem ve çalışma takvimi | mahallem, calismalar, calisma_form | Yağmur Sena YILMAZ |
| M5. Ekip sevk ve saha işlemleri | ekipler, sevk, is_emirlerim | Fadime ERSÖZ |
| M6. Acil durum yönetimi | acil_durum | Yağmur Sena YILMAZ |
| M7. Kullanıcı ve kategori yönetimi | kullanicilar, kullanici_form, kategoriler, profil | Yasin Kerem UZUN |

| Kişi | Modül dışı sorumlulukları |
|---|---|
| Fadime ERSÖZ | Veritabanı, herkese açık ihbar listesi, raporlar (filtreli rapor, CSV, tutanak), test senaryoları |
| Yasin Kerem UZUN | Üyelik ve oturum, şifre sıfırlama, yetki, sayfalama, iletişim mesajları, hata yönetimi, liderlik tablosu, güvenlik ve kurulum |
| Yağmur Sena YILMAZ | Arayüz tasarımı ve koyu tema, genel sayfalar, ihbar listeleri, ilçe-mahalle servisi, grafikler |

Tasarım belgeleri (akış şeması, ER diyagramı, wireframe, mockup) ve test senaryoları `docs` klasöründedir. Mockup'ların Figma dosyası: https://www.figma.com/design/LW7q3hxCiCVWQzNzCbeboZ/kentk%C4%B1lavuz

## Ekip

Fadime ERSÖZ · Yasin Kerem UZUN · Yağmur Sena YILMAZ - Danışman: Öğr. Gör. Dr. Semih GENÇAY
