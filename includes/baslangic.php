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
