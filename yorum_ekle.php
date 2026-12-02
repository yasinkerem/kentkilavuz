<?php
require_once 'includes/baslangic.php';

$oturum = giris_zorunlu();

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    yonlendir('panel.php');
}

$id = (int) ($_POST['ihbar_id'] ?? 0);
$metin = trim($_POST['metin'] ?? '');
$ihbar = satir_getir("SELECT * FROM ihbarlar WHERE id = ?", [$id]);

if (!$ihbar || !ihbar_sayfasini_gorebilir_mi($ihbar, $oturum)) {
    mesaj_ekle('hata', 'İhbar bulunamadı.');
    yonlendir('panel.php');
}

// Yorum kontrolleri
if ($ihbar['durum'] == 'İptal') {
    mesaj_ekle('hata', 'İptal edilmiş ihbara yorum yazılamaz.');
} elseif (mb_strlen($metin) < 3) {
    mesaj_ekle('hata', 'Yorum en az 3 karakter olmalı.');
} elseif (mb_strlen($metin) > 500) {
    mesaj_ekle('hata', 'Yorum en fazla 500 karakter olabilir.');
} else {
    sorgu("INSERT INTO yorumlar (ihbar_id, kullanici_id, metin) VALUES (?, ?, ?)", [$id, $oturum['id'], $metin]);
    mesaj_ekle('basari', 'Yorumunuz eklendi.');
}

yonlendir('ihbar_detay.php?id=' . $id);
