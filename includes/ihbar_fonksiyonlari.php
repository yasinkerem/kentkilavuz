<?php
// ---------- İhbar işlemleri ----------

function takip_no_uret()
{
    $yil = date('Y');
    $son = deger_getir(
        "SELECT MAX(CAST(SUBSTRING(takip_no, 9) AS UNSIGNED)) FROM ihbarlar WHERE takip_no LIKE ?",
        ['KK-' . $yil . '-%']
    );
    return 'KK-' . $yil . '-' . str_pad((int) $son + 1, 4, '0', STR_PAD_LEFT);
}

// Yüklenen fotoğrafı kontrol edip uploads klasörüne kaydeder.
// Başarılıysa dosya yolunu, hata varsa false döndürür ve $hata değişkenini doldurur.
function foto_yukle($dosya, &$hata)
{
    $izinli_turler = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $azami_boyut = 2 * 1024 * 1024;

    if ($dosya['error'] != UPLOAD_ERR_OK) {
        $hata = 'Fotoğraf yüklenemedi (hata kodu: ' . $dosya['error'] . ').';
        return false;
    }
    if ($dosya['size'] > $azami_boyut) {
        $hata = 'Fotoğraf en fazla 2 MB olabilir.';
        return false;
    }

    $tur = mime_content_type($dosya['tmp_name']);
    if (!isset($izinli_turler[$tur])) {
        $hata = 'Yalnızca JPG, PNG veya WEBP fotoğraf yükleyebilirsiniz.';
        return false;
    }

    $yeni_ad = 'uploads/ihbarlar/' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $izinli_turler[$tur];
    if (!move_uploaded_file($dosya['tmp_name'], __DIR__ . '/../' . $yeni_ad)) {
        $hata = 'Fotoğraf sunucuya kaydedilemedi.';
        return false;
    }
    return $yeni_ad;
}

define('AZAMI_FOTO', 5);

// Bir ihbarın fotoğrafları (sıralı)
function ihbar_fotolari($ihbar_id)
{
    return satirlar_getir("SELECT * FROM ihbar_fotolari WHERE ihbar_id = ? ORDER BY sira, id", [$ihbar_id]);
}

// $_FILES['foto'] çoklu seçimini tek tek dosya dizisine çevirir, boş alanları atlar
function yuklenen_dosyalar($anahtar)
{
    $liste = [];
    if (empty($_FILES[$anahtar]['name'])) {
        return $liste;
    }
    $adlar = (array) $_FILES[$anahtar]['name'];
    foreach ($adlar as $i => $ad) {
        if ($ad === '' || $_FILES[$anahtar]['error'][$i] == UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $liste[] = [
            'name' => $ad,
            'tmp_name' => $_FILES[$anahtar]['tmp_name'][$i],
            'size' => $_FILES[$anahtar]['size'][$i],
            'error' => $_FILES[$anahtar]['error'][$i],
        ];
    }
    return $liste;
}

// Birden fazla fotoğrafı yükler. Biri hata verirse yüklenenler silinir ve false döner.
function fotolari_yukle($dosyalar, &$hata)
{
    $yollar = [];
    foreach ($dosyalar as $dosya) {
        $yol = foto_yukle($dosya, $hata);
        if ($yol === false) {
            foreach ($yollar as $y) {
                foto_sil($y);
            }
            return false;
        }
        $yollar[] = $yol;
    }
    return $yollar;
}

// ihbar_fotolari tablosuna yeni fotoğrafları ekler
function fotolari_kaydet($ihbar_id, $yollar)
{
    $sira = (int) deger_getir("SELECT COALESCE(MAX(sira), 0) FROM ihbar_fotolari WHERE ihbar_id = ?", [$ihbar_id]);
    foreach ($yollar as $yol) {
        $sira++;
        sorgu("INSERT INTO ihbar_fotolari (ihbar_id, yol, sira) VALUES (?, ?, ?)", [$ihbar_id, $yol, $sira]);
    }
    kapak_foto_guncelle($ihbar_id);
}

// ihbarlar.foto sütunu ilk fotoğrafı (kapak) tutar; listeler ve harita bunu kullanır
function kapak_foto_guncelle($ihbar_id)
{
    $ilk = deger_getir("SELECT yol FROM ihbar_fotolari WHERE ihbar_id = ? ORDER BY sira, id LIMIT 1", [$ihbar_id]);
    sorgu("UPDATE ihbarlar SET foto = ? WHERE id = ?", [$ilk ?: null, $ihbar_id]);
}

// Çözüm onaylanınca ihbar sahibine KentPuan verilir (yalnızca bir kez): fotoğraflı 50, fotoğrafsız 10, artı 100 çözüm bonusu
function cozum_puani_ver($ihbar_id)
{
    $ihbar = satir_getir("SELECT kullanici_id, foto, puan_verildi FROM ihbarlar WHERE id = ?", [$ihbar_id]);
    if (!$ihbar || $ihbar['puan_verildi']) {
        return 0;
    }
    $puan = ($ihbar['foto'] ? 50 : 10) + 100;
    sorgu("UPDATE kullanicilar SET kent_puan = kent_puan + ? WHERE id = ?", [$puan, $ihbar['kullanici_id']]);
    sorgu("UPDATE ihbarlar SET puan_verildi = 1 WHERE id = ?", [$ihbar_id]);
    return $puan;
}

function foto_sil($yol)
{
    if ($yol && file_exists(__DIR__ . '/../' . $yol)) {
        unlink(__DIR__ . '/../' . $yol);
    }
}

// Herkese açık listelerde kişinin adını gizler: "Murat Şahin" -> "M*** Ş***"
function maskele($ad_soyad)
{
    $parcalar = explode(' ', trim($ad_soyad));
    $sonuc = [];
    foreach ($parcalar as $parca) {
        if ($parca != '') {
            $sonuc[] = mb_substr($parca, 0, 1) . '***';
        }
    }
    return implode(' ', $sonuc);
}

// Vatandaş yalnızca kendi ihbarını, saha şefi yalnızca ekibine atananları görebilir
function ihbari_gorebilir_mi($ihbar, $kullanici)
{
    if (in_array($kullanici['rol'], ['admin', 'operator'])) {
        return true;
    }
    if ($kullanici['rol'] == 'vatandas') {
        return $ihbar['kullanici_id'] == $kullanici['id'];
    }
    return deger_getir(
        "SELECT COUNT(*) FROM sevkler s JOIN ekipler e ON e.id = s.ekip_id WHERE s.ihbar_id = ? AND e.sef_id = ?",
        [$ihbar['id'], $kullanici['id']]
    ) > 0;
}

// Formdan gelen ihbar alanlarını okur ve kontrol eder, hataları dizi olarak döndürür
function ihbar_formunu_oku(&$form)
{
    $form['kategori_id'] = (int) ($_POST['kategori_id'] ?? 0);
    $form['mahalle_id'] = (int) ($_POST['mahalle_id'] ?? 0);
    $form['baslik'] = trim($_POST['baslik'] ?? '');
    $form['aciklama'] = trim($_POST['aciklama'] ?? '');
    $form['adres'] = trim($_POST['adres'] ?? '');
    $form['oncelik'] = $_POST['oncelik'] ?? '';
    $form['enlem'] = trim($_POST['enlem'] ?? '');
    $form['boylam'] = trim($_POST['boylam'] ?? '');

    $hatalar = [];
    if (!deger_getir("SELECT COUNT(*) FROM kategoriler WHERE id = ? AND aktif = 1", [$form['kategori_id']])) {
        $hatalar[] = 'Sorunun türünü seçin.';
    }
    if (mb_strlen($form['baslik']) < 5) {
        $hatalar[] = 'Başlık en az 5 karakter olmalı.';
    }
    if (mb_strlen($form['aciklama']) < 20) {
        $hatalar[] = 'Açıklama en az 20 karakter olmalı.';
    }
    if (!in_array($form['oncelik'], ['Düşük', 'Normal', 'Yüksek', 'Acil'])) {
        $hatalar[] = 'Öncelik seçin.';
    }
    if (!deger_getir("SELECT COUNT(*) FROM mahalleler WHERE id = ?", [$form['mahalle_id']])) {
        $hatalar[] = 'Mahalle seçin.';
    }

    // Konum haritadan seçilir, Manisa dışı kabul edilmez (manisa_icinde_mi)
    if (!is_numeric($form['enlem']) || !is_numeric($form['boylam'])) {
        $hatalar[] = 'Haritaya tıklayarak sorunun konumunu işaretleyin.';
    } elseif (!manisa_icinde_mi((float) $form['enlem'], (float) $form['boylam'])) {
        $hatalar[] = 'Seçilen konum Manisa sınırları dışında. Manisa içinde bir konum seçin.';
    }
    return $hatalar;
}
