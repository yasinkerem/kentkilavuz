<?php
session_start();
date_default_timezone_set('Europe/Istanbul');

// Veritabanı hataları istisna (exception) olarak fırlatılsın, try/catch ile yakalanabilsin
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once __DIR__ . '/../config/baglanti.php';
require_once __DIR__ . '/fonksiyonlar.php';
require_once __DIR__ . '/gorunum.php';
require_once __DIR__ . '/ihbar_fonksiyonlari.php';
require_once __DIR__ . '/ihbar_etkilesim.php';

// try/catch ile yakalanmayan hatalar kullanıcıya hata sayfası olarak gösterilir
set_exception_handler('hata_yakala');

// Oturum açıkken hesap pasife alınmış, silinmiş ya da rolü değişmiş olabilir. Her istekte veritabanından kontrol edilir.
if (giris_yapmis_mi()) {
    $guncel = satir_getir("SELECT rol, aktif FROM kullanicilar WHERE id = ?", [$_SESSION['kullanici']['id']]);
    if (!$guncel || !$guncel['aktif']) {
        unset($_SESSION['kullanici']);
        mesaj_ekle('bilgi', 'Hesabınız kapatıldığı için oturumunuz sonlandırıldı.');
    } else {
        $_SESSION['kullanici']['rol'] = $guncel['rol'];
    }
}
