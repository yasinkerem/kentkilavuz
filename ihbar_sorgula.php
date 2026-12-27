<?php
require_once 'includes/baslangic.php';

$takip_no = strtoupper(trim($_GET['takip_no'] ?? ''));
$ihbar = null;
$hata = '';

if ($takip_no != '') {
    if (!preg_match('/^KK-\d{4}-\d{4,}$/', $takip_no)) {
        $hata = 'Takip numarası KK-2026-0001 biçiminde olmalıdır.';
    } else {
        $ihbar = satir_getir(
            "SELECT i.*, k.ad AS kategori, k.sorumlu_birim, m.ad AS mahalle, m.ilce
             FROM ihbarlar i
             JOIN kategoriler k ON k.id = i.kategori_id
             JOIN mahalleler m ON m.id = i.mahalle_id
             WHERE i.takip_no = ? AND i.durum <> 'Onay Bekliyor'",
            [$takip_no]
        );
        if (!$ihbar) {
            $hata = $takip_no . ' numaralı bir ihbar bulunamadı.';
        }
    }
}

// İptal edilmemiş ihbarın yorumları da gösterilir
$yorumlar = [];
if ($ihbar && $ihbar['durum'] != 'İptal') {
    $yorumlar = satirlar_getir(
        "SELECT y.metin, y.tarih, u.ad_soyad, u.rol FROM yorumlar y
         JOIN kullanicilar u ON u.id = y.kullanici_id
         WHERE y.ihbar_id = ? AND y.durum = 'Yayında' ORDER BY y.tarih",
        [$ihbar['id']]
    );
}

// Çözüm fotoğrafı, operatör çözümü onayladıktan sonra herkese gösterilir
$cozum_foto = null;
if ($ihbar && $ihbar['durum'] == 'Çözüldü') {
    $cozum_foto = deger_getir(
        "SELECT kanit_foto FROM sevkler WHERE ihbar_id = ? AND tamamlandi = 1 AND kanit_foto IS NOT NULL
         ORDER BY tamamlanma_tarihi DESC LIMIT 1",
        [$ihbar['id']]
    );
}

// Durum çizelgesi için hangi adımda olduğumuzu buluyoruz
$adimlar = ['Bekliyor', 'Ekip Yolda', 'Çalışılıyor', 'Çözüldü'];
$simdiki_adim = $ihbar ? array_search($ihbar['durum'] == 'Çözüm Onayı Bekliyor' ? 'Çalışılıyor' : $ihbar['durum'], $adimlar) : false;

$sayfa_basligi = 'İhbar Sorgula';
$aktif_sayfa = 'sorgula';
require 'includes/header.php';
?>

<section class="sayfa-ust">
    <div class="kapsayici">
        <h1>İhbar Sorgula</h1>
        <p>Takip numaranızla ihbarınızın hangi aşamada olduğunu öğrenin.</p>
    </div>
</section>

<div class="kapsayici" style="max-width:820px;margin-top:28px">
    <form class="kart" method="get" style="margin-bottom:20px">
        <label for="takip_no" style="font-weight:600;display:block;margin-bottom:6px">Takip numarası</label>
        <div class="arama-satiri">
            <input type="text" id="takip_no" name="takip_no" value="<?= e($takip_no) ?>" placeholder="KK-2026-0001" required>
            <button type="submit" class="buton"><?= ikon('ara', 18) ?> Sorgula</button>
        </div>
    </form>

    <?php if ($hata): ?>
        <div class="uyari uyari-hata"><?= e($hata) ?></div>
    <?php endif; ?>

    <?php if ($ihbar): ?>
        <div class="kart">
            <?php if ($ihbar['durum'] != 'İptal'): ?>
                <?php if ($ihbar['foto']): ?>
                    <img src="<?= e($ihbar['foto']) ?>" alt="İhbar fotoğrafı" class="detay-foto">
                <?php else: ?>
                    <div class="foto-yok"><span><?= ikon('kamera', 22) ?> Bildiren kişi fotoğraf eklememiş</span></div>
                <?php endif; ?>
                <?php if ($cozum_foto): ?>
                    <h3>Çözüm fotoğrafı</h3>
                    <img src="<?= e($cozum_foto) ?>" alt="Çözüm fotoğrafı" class="detay-foto">
                <?php endif; ?>
            <?php endif; ?>

            <div class="ihbar-ozet-ust">
                <div>
                    <small style="color:var(--yazi-soluk)"><?= e($ihbar['takip_no']) ?></small>
                    <h2 style="margin:2px 0 0"><?= e($ihbar['baslik']) ?></h2>
                </div>
                <?= durum_etiketi($ihbar['durum']) ?>
            </div>

            <?php if ($ihbar['durum'] == 'İptal'): ?>
                <div class="uyari uyari-bilgi" style="margin-top:20px">Bu ihbar iptal edilmiştir.</div>
            <?php else: ?>
                <div class="takip-adimlari">
                    <?php foreach ($adimlar as $sira => $adim):
                        $sinif = '';
                        if ($sira < $simdiki_adim || $ihbar['durum'] == 'Çözüldü') $sinif = 'tamam';
                        elseif ($sira == $simdiki_adim) $sinif = 'simdi';
                    ?>
                        <div class="takip-adim <?= $sinif ?>">
                            <span><?= $sinif == 'tamam' ? '✓' : $sira + 1 ?></span>
                            <?= $adim ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <hr style="border:0;border-top:1px solid var(--cizgi);margin:24px 0">

            <dl class="bilgi-listesi">
                <dt>Kategori</dt><dd><?= e($ihbar['kategori']) ?></dd>
                <dt>Sorumlu birim</dt><dd><?= e($ihbar['sorumlu_birim']) ?></dd>
                <dt>Konum</dt><dd><?= e($ihbar['mahalle']) ?> Mah., <?= e($ihbar['ilce']) ?><?= $ihbar['adres'] ? ' - ' . e($ihbar['adres']) : '' ?></dd>
                <dt>Öncelik</dt><dd><?= oncelik_etiketi($ihbar['oncelik']) ?></dd>
                <dt>Bildirim tarihi</dt><dd><?= tarih_tr($ihbar['olusturma_tarihi']) ?></dd>
                <?php if ($ihbar['cozum_tarihi']): ?>
                    <dt>Çözüm tarihi</dt><dd><?= tarih_tr($ihbar['cozum_tarihi']) ?></dd>
                <?php endif; ?>
                <dt>Açıklama</dt><dd><?= nl2br(e($ihbar['aciklama'])) ?></dd>
            </dl>
        </div>

        <?php if ($ihbar['durum'] != 'İptal'): ?>
            <div class="kart" style="margin-top:20px">
                <h3>Notlar ve yorumlar (<?= count($yorumlar) ?>)</h3>
                <?php if (count($yorumlar) == 0): ?>
                    <p style="color:var(--yazi-soluk);margin:0">Henüz yorum yok.</p>
                <?php endif; ?>
                <?php foreach ($yorumlar as $y): ?>
                    <div class="yorum">
                        <span class="avatar"><?= e(bas_harfler($y['ad_soyad'])) ?></span>
                        <div>
                            <div class="yorum-ust">
                                <?php if ($y['rol'] == 'vatandas'): ?>
                                    <strong><?= e(maskele($y['ad_soyad'])) ?></strong>
                                <?php else: ?>
                                    <strong><?= e($y['ad_soyad']) ?></strong>
                                    <span class="personel-rozet"><?= rol_adi($y['rol']) ?></span>
                                <?php endif; ?>
                                · <?= ne_zaman($y['tarih']) ?>
                            </div>
                            <p><?= nl2br(e($y['metin'])) ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (!giris_yapmis_mi()): ?>
                    <p style="color:var(--yazi-soluk);font-size:14px;margin:16px 0 0">Yorum yazmak ve destek vermek için <a href="giris.php">giriş yapın</a>.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php elseif ($takip_no == ''): ?>
        <div class="kart bos-durum">
            <?= ikon('ara', 40) ?>
            <p>İhbar oluşturduğunuzda size verilen takip numarasını yukarıya yazın.</p>
        </div>
    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
