<?php
// İhbar detay sayfasındaki yorum listesi ve yorum formu. $ihbar ve $oturum ihbar_detay.php'den gelir.
$yorumlar = satirlar_getir(
    "SELECT y.*, u.ad_soyad, u.rol FROM yorumlar y
     JOIN kullanicilar u ON u.id = y.kullanici_id
     WHERE y.ihbar_id = ? ORDER BY y.tarih",
    [$ihbar['id']]
);
?>
<div class="kart">
    <h3>Notlar ve yorumlar (<?= count($yorumlar) ?>)</h3>
    <?php if (count($yorumlar) == 0): ?>
        <p style="color:var(--yazi-soluk);margin:0">Henüz yorum yok.</p>
    <?php endif; ?>
    <?php foreach ($yorumlar as $y): ?>
        <div class="yorum">
            <span class="avatar"><?= e(bas_harfler($y['ad_soyad'])) ?></span>
            <div style="flex:1">
                <div class="yorum-ust">
                    <strong><?= e(yorum_yazari($y, $oturum)) ?></strong>
                    <?php if ($y['rol'] != 'vatandas'): ?>
                        <span class="personel-rozet"><?= rol_adi($y['rol']) ?></span>
                    <?php endif; ?>
                    · <?= ne_zaman($y['tarih']) ?>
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
            <button type="submit" class="buton"><?= ikon('gonder', 16) ?> Gönder</button>
        </form>
    <?php endif; ?>
</div>
