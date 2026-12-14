<?php
require_once 'includes/baslangic.php';

// Seçilen tema bir yıl boyunca çerezde saklanır
$tema = ($_GET['tema'] ?? '') == 'koyu' ? 'koyu' : 'acik';
setcookie('tema', $tema, time() + 60 * 60 * 24 * 365);

// Tema düğmesine basılan sayfaya geri dönülür. Projede olmayan bir dosya adı gelirse ana sayfaya gidilir.
$geri = $_GET['geri'] ?? 'index.php';
if (!file_exists($geri)) {
    $geri = 'index.php';
}
yonlendir($geri);
