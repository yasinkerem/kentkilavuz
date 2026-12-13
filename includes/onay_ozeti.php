<?php
// Operatör ve yönetici panelinin üstündeki "bekleyen onaylar" kartı
$onay_sayilari = satir_getir(
    "SELECT (SELECT COUNT(*) FROM ihbarlar WHERE durum = 'Onay Bekliyor') AS ihbar,
            (SELECT COUNT(*) FROM ihbarlar WHERE durum = 'Çözüm Onayı Bekliyor') AS cozum,
            (SELECT COUNT(*) FROM yorumlar WHERE durum = 'Onay Bekliyor') AS yorum"
);
$onay_toplam = (int) $onay_sayilari['ihbar'] + (int) $onay_sayilari['cozum'] + (int) $onay_sayilari['yorum'];
?>
<div class="kart onay-kutu bosluk-alt">
    <div class="kart-baslik">
        <h3>Bekleyen onaylar (<?= $onay_toplam ?>)</h3>
        <a href="onay_merkezi.php" class="buton buton-kucuk">Onay Merkezi</a>
    </div>
    <div class="kucuk-bilgi">
        <span><?= (int) $onay_sayilari['ihbar'] ?> yeni ihbar</span>
        <span><?= (int) $onay_sayilari['cozum'] ?> çözüm onayı</span>
        <span><?= (int) $onay_sayilari['yorum'] ?> yorum</span>
    </div>
</div>
