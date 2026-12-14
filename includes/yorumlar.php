<?php
// İhbar detay sayfasındaki yorum listesi ve yorum formu. $ihbar ve $oturum ihbar_detay.php'den gelir.
$yorumlar = satirlar_getir(
    "SELECT y.*, u.ad_soyad, u.rol FROM yorumlar y
     JOIN kullanicilar u ON u.id = y.kullanici_id
     WHERE y.ihbar_id = ?
       AND (y.durum = 'Yayında' OR y.kullanici_id = ? OR (? = 1 AND y.durum = 'Onay Bekliyor'))
     ORDER BY y.tarih",
    [$ihbar['id'], $oturum['id'], in_array($oturum['rol'], ['admin', 'operator']) ? 1 : 0]
);
?>
<div class="kart">
    <h3>Notlar ve yorumlar (<?= count($yorumlar) ?>)</h3>
    <?php if (count($yorumlar) == 0): ?>
        <p style="color:var(--yazi-soluk);margin:0">Henüz yorum yok.</p>
    <?php endif; ?>
    <?php foreach ($yorumlar as $y): ?>
        <div class="yorum <?= $y['durum'] != 'Yayında' ? 'yorum-bekleyen' : '' ?>">
            <span class="avatar"><?= e(bas_harfler($y['ad_soyad'])) ?></span>
            <div style="flex:1">
                <div class="yorum-ust">
                    <strong><?= e(yorum_yazari($y, $oturum)) ?></strong>
                    <?php if ($y['rol'] != 'vatandas'): ?>
                        <span class="personel-rozet"><?= rol_adi($y['rol']) ?></span>
                    <?php endif; ?>
                    · <?= ne_zaman($y['tarih']) ?>
                    <?php if ($y['durum'] == 'Onay Bekliyor'): ?><span class="etiket etiket-onay">Onay bekliyor</span><?php endif; ?>
                    <?php if ($y['durum'] == 'Reddedildi'): ?><span class="etiket etiket-iptal">Reddedildi</span><?php endif; ?>
                </div>
                <p><?= nl2br(e($y['metin'])) ?></p>
            </div>
            <?php if ($y['kullanici_id'] == $oturum['id'] || $oturum['rol'] == 'admin'): ?>
                <form action="yorum_sil.php" method="post" data-onay="Yorum silinsin mi?">
                    <input type="hidden" name="id" value="<?= $y['id'] ?>">
                    <button type="submit" class="buton buton-gri buton-ikon" title="Yorumu sil"><?= ikon('sil', 14) ?></button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <?php if ($ihbar['durum'] != 'İptal'): ?>
        <form action="yorum_ekle.php" method="post" class="yorum-formu">
            <input type="hidden" name="ihbar_id" value="<?= $ihbar['id'] ?>">
            <label for="metin">Yorum yaz</label>
            <textarea id="metin" name="metin" rows="3" maxlength="500" data-sayac="3" placeholder="Bu sorunla ilgili bilginizi paylaşın"></textarea>
            <?php if ($oturum['rol'] == 'vatandas'): ?><small style="color:var(--yazi-soluk)">Yorumunuz operatör onayından sonra yayınlanır.</small><?php endif; ?>
            <button type="submit" class="buton"><?= ikon('gonder', 16) ?> Gönder</button>
        </form>
    <?php endif; ?>
</div>
