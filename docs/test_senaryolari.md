# KentKılavuz Test Senaryoları

Her senaryo örnek verilerle (ilk kurulumdaki veritabanı) elle denenebilir. Beklenen sonuç gerçekleşmezse senaryo "Kaldı" olarak işaretlenir.

## Üyelik, oturum ve yetki

| No | Senaryo | Adımlar | Beklenen sonuç |
|---|---|---|---|
| T1 | Kayıt formu kontrolü | Boş formla "Kayıt Ol" | Hatalar liste halinde gösterilir, yazılanlar kaybolmaz |
| T2 | Aynı e-postayla ikinci kayıt | murat@ornek.com ile kayıt ol | "Bu e-posta adresiyle daha önce kayıt olunmuş" |
| T3 | Yanlış parola | murat@ornek.com / yanlis1 | "E-posta veya parola hatalı" |
| T4 | Yetkisiz sayfa | Vatandaşla `kullanicilar.php` aç | 403 yetkisiz erişim sayfası |
| T5 | Şifremi unuttum | can@ornek.com için kod oluştur, kodla yeni parola belirle | Yeni parolayla giriş yapılır, kod ikinci kez kullanılamaz |

## İhbar (M1) ve konum (M2)

| No | Senaryo | Adımlar | Beklenen sonuç |
|---|---|---|---|
| T6 | Kısa açıklama | 20 karakterden kısa açıklamayla ihbar | "Açıklama en az 20 karakter olmalı" |
| T7 | Büyük ya da resim olmayan dosya | 2 MB üstü veya .txt dosyası yükle | Fotoğraf reddedilir |
| T8 | Manisa dışı konum | Haritada Manisa dışına tıkla, gönder | "Seçilen konum Manisa sınırları dışında" |
| T9 | 150 m kuralı | KK-2026-0001 yanına "Su ve Kanalizasyon" ihbarı | Kayıt açılmaz, o ihbara destek önerilir |
| T10 | Yeni ihbar | Fotoğraflı ihbar aç | Takip numarası verilir, ihbar "Onay Bekliyor" olur, puan verilmez |
| T11 | Başkasının ihbarını düzenleme | Murat ile `ihbar_duzenle.php?id=3` | "İhbar bulunamadı" |
| T12 | İlçe-mahalle | Kayıt formunda ilçe Yunusemre seç | Mahalle listesinde yalnızca Muradiye, Güzelyurt, Laleli, Uncubozköy ve Kuyualan |

## Destek ve yorum (M3)

| No | Senaryo | Adımlar | Beklenen sonuç |
|---|---|---|---|
| T13 | Kendi ihbarına destek | Murat ile KK-2026-0001 detay | Destek düğmesi yok, "Kendi ihbarınıza destek veremezsiniz" |
| T14 | Günlük sınır | Ayşe ile bir ihbara destek ver, sonra ikinciye | İkincide "Günde en fazla 1 destek" |
| T15 | Destek puanı | Destek ver | +15 KentPuan |
| T16 | Yorum silme yetkisi | Başkasının yorumunu silmeye çalış | "Bu yorumu silme yetkiniz yok" |

## Mahallem, çalışma takvimi (M4) ve kategori (M7)

| No | Senaryo | Adımlar | Beklenen sonuç |
|---|---|---|---|
| T17 | Ters tarih | Bitişi başlangıçtan önce çalışma ekle | "Bitiş tarihi başlangıç tarihinden önce olamaz" |
| T18 | Tamamlanmış çalışma | "Kaldırım düzenleme" çalışmasını düzenlemeye çalış | "Tamamlanmış çalışma düzenlenemez" |
| T19 | Açık ihbarlı kategori | "Su ve Kanalizasyon" kategorisini sil | Silinmez, pasife alınır, ihbar formunda görünmez |
| T20 | Son yönetici | Tek yönetici varken onu silmeye ya da rolünü düşürmeye çalış | İşlem reddedilir |

## Ekip sevk ve saha (M5)

| No | Senaryo | Adımlar | Beklenen sonuç |
|---|---|---|---|
| T21 | Uygun ekip | Ekip Sevk ekranında KK-2026-0009 | Yalnızca PRK-01 (aynı kategori, müsait) listelenir |
| T22 | Sevk | KK-2026-0009'u PRK-01'e sevk et | İhbar "Ekip Yolda", ekip "Görevde" |
| T23 | Kapalı ihbara sevk | Çözülmüş ihbar için sevk formu gönder | "çözülmüş bir ihbar, ekip sevk edilemez" |
| T24 | Kanıtsız kapatma | Saha şefi fotoğrafsız kapatmaya çalışır | "Kanıt fotoğrafı yüklemeden iş kapatılamaz" |
| T25 | Kapatma | Fotoğraf ve 8+ karakter notla kapat | İhbar "Çözüm Onayı Bekliyor", ekip "Müsait", puan henüz verilmez |

## Acil durum (M6), raporlar ve diğer

| No | Senaryo | Adımlar | Beklenen sonuç |
|---|---|---|---|
| T26 | Acil olmayan ihbar | Yüksek öncelikli ihbar için acil uyarı | "yalnızca Acil öncelikli ihbar için başlatılabilir" |
| T27 | Acil uyarı | KK-2026-0010 için Kritik uyarı | Sesli ve yanıp sönen uyarı |
| T28 | Filtreli rapor | Kategori "Yol ve Kaldırım" | Kartlar, tablo ve grafikler yalnızca o kategoriye göre değişir |
| T29 | CSV | "CSV İndir" ve Excel'de aç | Türkçe karakterler doğru, sütunlar ayrı |
| T30 | Tutanak | Çözülmüş ihbarda "Tutanak (yazdır)" | A4 tutanak, yazdırırken menü ve düğmeler gizli |
| T31 | 404 | `http://localhost/kentkilavuz/olmayan.php` | Özel 404 sayfası |
| T32 | Koyu tema | Menüdeki ay simgesine tıkla, sayfayı yenile | Koyu tema açılır ve tercih korunur |
| T33 | Çoklu fotoğraf | İhbar açarken 3 fotoğraf seç, sonra 6 fotoğraf seç | 3 fotoğraf galeride görünür; 6 seçilince "En fazla 5 fotoğraf" hatası |
| T34 | Onay bekleyen ihbar | Vatandaşla ihbar aç, çıkış yap, ziyaretçi olarak Tüm İhbarlar'a bak | İhbar listede ve haritada görünmez; başka vatandaş detay linkini açınca 404 |
| T35 | İhbar onayı | Operatör: Onay Merkezi, ihbarı aç, Onayla | Durum "Bekliyor", artık herkese açık listede görünür |
| T36 | İhbar reddi | Operatör: ret nedeni boş bırakıp Reddet, sonra nedeni yazıp Reddet | İlkinde hata; ikincisinde "İptal", vatandaş nedeni görür |
| T37 | Çözüm onayı | Saha şefi kanıtla kapatır, operatör ihbarı açar, kanıtı inceler, Çözümü Onayla | "Çözüldü", sahibine +100 (+50 fotoğraflı) KentPuan, ikinci onayda puan tekrar verilmez |
| T38 | Çözüm geri gönderme | Operatör: not yazıp Geri Gönder | İhbar "Çalışılıyor", ekip "Görevde", saha şefi notu İş Emirlerim'de görür |
| T39 | Yorum onayı | Vatandaş yorum yazar; ziyaretçi ve başka vatandaş bakar; operatör Onay Merkezi'nden Yayınla der | Önce yalnızca yazar "Onay bekliyor" etiketiyle görür; onaydan sonra herkes görür; Reddet'te yayınlanmaz |
| T40 | Personel yorumu | Operatör yorum yazar | Onay beklemeden yayınlanır |

## Otomatik testler

Geliştirme sırasında her hafta bu senaryoların çoğu komut satırından (curl ile) otomatik olarak da denendi. 3-8. haftalarda toplam 530'u aşkın kontrolün hepsi geçti. Onay akışı (ihbar onayı, çözüm onayı, yorum onayı, çoklu fotoğraf) için ayrıca 47 kontrol yapıldı ve hepsi geçti.
