<?php
// ihbar_olustur.php ve ihbar_duzenle.php sayfalarındaki ortak form
$oncelikler = ['Düşük' => 'dusuk', 'Normal' => 'normal', 'Yüksek' => 'yuksek', 'Acil' => 'acil'];
?>
<?php hatalari_goster($hatalar); ?>

<?php if ($duzenleme): ?>
    <div class="uyari uyari-bilgi">Kaydettiğiniz değişiklikler operatör onayından sonra yeniden yayınlanır.</div>
<?php endif; ?>

<?php if (!empty($yakin_ihbar)): ?>
    <div class="uyari uyari-bilgi">
        <strong>Bu sorun zaten bildirilmiş olabilir.</strong>
        150 m yakında aynı türde açık bir ihbar var: <?= e($yakin_ihbar['takip_no']) ?> - <?= e($yakin_ihbar['baslik']) ?>.
        Yeni ihbar açmak yerine o ihbara destek verebilirsiniz.
        <a href="ihbar_detay.php?id=<?= $yakin_ihbar['id'] ?>">İhbarı görüntüle ve destek ver</a>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" novalidate>
    <div class="kart bosluk-alt">
        <h3>1. Sorunun türü</h3>
        <div class="secim-kartlari">
            <?php foreach ($kategoriler as $k): ?>
                <label class="secim-karti" style="--renk:<?= e($k['renk']) ?>">
                    <input type="radio" name="kategori_id" value="<?= $k['id'] ?>" <?= $form['kategori_id'] == $k['id'] ? 'checked' : '' ?>>
                    <span><i><?= ikon($k['ikon'], 18) ?></i> <?= e($k['ad']) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="kart bosluk-alt">
        <h3>2. Sorunu anlatın</h3>
        <div class="form-satir">
            <label for="baslik">Başlık</label>
            <input type="text" id="baslik" name="baslik" maxlength="120" value="<?= e($form['baslik']) ?>" placeholder="Örn: Sokak lambası yanmıyor">
        </div>
        <div class="form-satir">
            <label for="aciklama">Açıklama</label>
            <textarea id="aciklama" name="aciklama" rows="5" data-sayac="20" placeholder="Sorunu, ne zamandır devam ettiğini ve tehlike durumunu kısaca yazın."><?= e($form['aciklama']) ?></textarea>
        </div>
        <div class="form-satir">
            <label>Öncelik</label>
            <div class="oncelik-secimi">
                <?php foreach ($oncelikler as $o => $sinif): ?>
                    <label class="oncelik oncelik-<?= $sinif ?>">
                        <input type="radio" name="oncelik" value="<?= $o ?>" <?= $form['oncelik'] == $o ? 'checked' : '' ?>>
                        <span><?= $o ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <small>Can ve mal güvenliğini tehdit eden durumlar için "Acil" seçin.</small>
        </div>
    </div>

    <div class="kart bosluk-alt">
        <h3>3. Konum ve fotoğraf</h3>
        <div class="form-ikili">
            <?php $secili_mahalle_id = $form['mahalle_id']; require __DIR__ . '/ilce_mahalle.php'; ?>
        </div>
        <div class="form-satir">
            <label for="adres">Sokak / adres tarifi</label>
            <input type="text" id="adres" name="adres" maxlength="200" value="<?= e($form['adres']) ?>" placeholder="Örn: Atatürk Cad. No: 42 önü">
        </div>

        <?php require __DIR__ . '/konum_secici.php'; ?>

        <div class="form-satir">
            <?php $mevcut_fotolar = $mevcut_fotolar ?? []; $kalan_hak = AZAMI_FOTO - count($mevcut_fotolar); ?>
            <label for="foto">Fotoğraflar <small>(isteğe bağlı, en fazla <?= AZAMI_FOTO ?> adet, JPG/PNG/WEBP, büyük fotoğraflar kendiliğinden küçültülür)</small></label>
            <?php foreach ($mevcut_fotolar as $mf): ?>
                <div class="mevcut-foto">
                    <img src="<?= e($mf['yol']) ?>" alt="Mevcut fotoğraf">
                    <label class="onay-kutusu"><input type="checkbox" name="foto_kaldir[]" value="<?= $mf['id'] ?>"> Kaldır</label>
                </div>
            <?php endforeach; ?>
            <div class="dosya-alani">
                <?= ikon('kamera', 28) ?>
                <div>Sorunu gösteren fotoğrafları ekleyin</div>
                <input type="file" id="foto-kamera" class="gizli-dosya" accept="image/*" capture="environment">
                <input type="file" id="foto" class="gizli-dosya" name="foto[]" multiple data-azami="<?= max($kalan_hak, 0) ?>" accept="image/jpeg,image/png,image/webp">
                <div class="foto-dugmeleri">
                    <label for="foto-kamera" class="buton"><?= ikon('kamera', 18) ?> Fotoğraf çek</label>
                    <label for="foto" class="buton buton-gri">Galeriden seç</label>
                </div>
                <div id="foto-onizleme-listesi"></div>
                <button type="button" id="foto-temizle" class="buton buton-gri buton-kucuk" hidden>Fotoğrafları kaldır</button>
            </div>
        </div>
    </div>

    <div class="islemler">
        <button type="submit" class="buton buton-buyuk"><?= ikon('gonder', 18) ?> <?= $duzenleme ? 'Değişiklikleri Kaydet' : 'İhbarı Gönder' ?></button>
        <a href="<?= $duzenleme ? 'ihbar_detay.php?id=' . $form['id'] : 'panel.php' ?>" class="buton buton-gri buton-buyuk">Vazgeç</a>
    </div>
</form>
