<?php
// İhbar detay sayfasındaki destek kutusu. $ihbar ve $oturum ihbar_detay.php'den gelir.
$destek_sayisi = deger_getir("SELECT COUNT(*) FROM destekler WHERE ihbar_id = ?", [$ihbar['id']]);
$destek_verdi_mi = deger_getir("SELECT COUNT(*) FROM destekler WHERE ihbar_id = ? AND kullanici_id = ?", [$ihbar['id'], $oturum['id']]);
$destek_engeli = destek_engeli($ihbar, $oturum);
?>
<div class="kart bosluk-alt destek-kutu">
    <h3><?= ikon('kisiler', 18) ?> Ben de yaşıyorum</h3>
    <p class="destek-sayi"><strong><?= $destek_sayisi ?></strong> kişi bu sorunu yaşadığını belirtti.</p>
    <?php if ($destek_verdi_mi): ?>
        <p class="destek-verildi"><?= ikon('onay', 16) ?> Bu ihbara destek verdiniz.</p>
    <?php elseif ($destek_engeli == ''): ?>
        <form action="destek_ver.php" method="post">
            <input type="hidden" name="ihbar_id" value="<?= $ihbar['id'] ?>">
            <button type="submit" class="buton buton-vurgu buton-tam">+1 Destek Ver</button>
        </form>
        <small>Destek verdiğinizde <?= DESTEK_PUANI ?> KentPuan kazanırsınız. Günde 1 destek verebilirsiniz.</small>
    <?php else: ?>
        <small><?= e($destek_engeli) ?></small>
    <?php endif; ?>
</div>
