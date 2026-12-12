<?php
require_once 'includes/baslangic.php';

yetki_kontrol(['admin', 'operator']);

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    yonlendir('calismalar.php');
}

$calisma = satir_getir("SELECT id, baslik FROM calismalar WHERE id = ?", [(int) ($_POST['id'] ?? 0)]);

if ($calisma) {
    sorgu("DELETE FROM calismalar WHERE id = ?", [$calisma['id']]);
    mesaj_ekle('basari', '"' . $calisma['baslik'] . '" çalışması silindi.');
} else {
    mesaj_ekle('hata', 'Çalışma bulunamadı.');
}

yonlendir('calismalar.php');
