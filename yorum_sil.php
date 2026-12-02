<?php
require_once 'includes/baslangic.php';

$oturum = giris_zorunlu();

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    yonlendir('panel.php');
}

$yorum = satir_getir("SELECT * FROM yorumlar WHERE id = ?", [(int) ($_POST['id'] ?? 0)]);

// Yorumu yalnızca yazan kişi ya da yönetici silebilir
if (!$yorum || ($yorum['kullanici_id'] != $oturum['id'] && $oturum['rol'] != 'admin')) {
    mesaj_ekle('hata', 'Bu yorumu silme yetkiniz yok.');
    yonlendir('panel.php');
}

sorgu("DELETE FROM yorumlar WHERE id = ?", [$yorum['id']]);
mesaj_ekle('basari', 'Yorum silindi.');
yonlendir('ihbar_detay.php?id=' . $yorum['ihbar_id']);
