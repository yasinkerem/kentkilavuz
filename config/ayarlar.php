<?php
// Yayındaki sunucunun bilgileri ayarlar_sunucu.php dosyasındadır.
// O dosya yalnızca sunucuda durur, GitHub'a yüklenmez.
if (file_exists(__DIR__ . '/ayarlar_sunucu.php')) {
    require_once __DIR__ . '/ayarlar_sunucu.php';
} else {
    // WAMP varsayılanları: kullanıcı root, parola boş.
    define('DB_HOST', 'localhost');
    define('DB_KULLANICI', 'root');
    define('DB_PAROLA', '');
    define('DB_ADI', 'kent_kilavuz');
    define('DB_PORT', 3306);
    define('YAYINDA', false);
}

define('SITE_ADI', 'KentKılavuz');
define('SITE_SLOGAN', 'Manisa Akıllı Şehir İhbar Sistemi');
