<?php
require_once 'includes/baslangic.php';

$oturum = giris_zorunlu();

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    yonlendir('tum_ihbarlar.php');
}

$id = (int) ($_POST['ihbar_id'] ?? 0);
$ihbar = satir_getir("SELECT * FROM ihbarlar WHERE id = ?", [$id]);

if (!$ihbar || !ihbar_sayfasini_gorebilir_mi($ihbar, $oturum)) {
    mesaj_ekle('hata', 'İhbar bulunamadı.');
    yonlendir('tum_ihbarlar.php');
}

// Kurallar: kendi ihbarı, tekrar destek, günlük sınır
$engel = destek_engeli($ihbar, $oturum);
if ($engel != '') {
    mesaj_ekle('hata', $engel);
    yonlendir('ihbar_detay.php?id=' . $id);
}

try {
    sorgu("INSERT INTO destekler (ihbar_id, kullanici_id) VALUES (?, ?)", [$id, $oturum['id']]);
    sorgu("UPDATE kullanicilar SET kent_puan = kent_puan + ? WHERE id = ?", [DESTEK_PUANI, $oturum['id']]);
    mesaj_ekle('basari', 'Desteğiniz kaydedildi, ' . DESTEK_PUANI . ' KentPuan kazandınız.');
} catch (mysqli_sql_exception $hata) {
    // Çift tıklamada UNIQUE anahtar ikinci kaydı engeller (1062)
    mesaj_ekle('hata', 'Bu ihbara zaten destek verdiniz.');
}

yonlendir('ihbar_detay.php?id=' . $id);
