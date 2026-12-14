<?php
require_once 'includes/baslangic.php';

$oturum = giris_zorunlu();

// En çok KentPuan toplayan 10 vatandaş
$liste = satirlar_getir(
    "SELECT k.id, k.ad_soyad, k.kent_puan, m.ad AS mahalle,
            (SELECT COUNT(*) FROM ihbarlar i WHERE i.kullanici_id = k.id AND i.durum NOT IN ('İptal', 'Onay Bekliyor')) AS ihbar,
            (SELECT COUNT(*) FROM destekler d WHERE d.kullanici_id = k.id) AS destek
     FROM kullanicilar k
     LEFT JOIN mahalleler m ON m.id = k.mahalle_id
     WHERE k.rol = 'vatandas' AND k.aktif = 1
     ORDER BY k.kent_puan DESC, k.kayit_tarihi
     LIMIT 10"
);

// Vatandaşın kendi sırası: kendisinden fazla puanı olanların sayısı + 1
$benim_siram = null;
if ($oturum['rol'] == 'vatandas') {
    $puanim = deger_getir("SELECT kent_puan FROM kullanicilar WHERE id = ?", [$oturum['id']]);
    $benim_siram = deger_getir(
        "SELECT COUNT(*) FROM kullanicilar WHERE rol = 'vatandas' AND aktif = 1 AND kent_puan > ?",
        [$puanim]
    ) + 1;
}

$sayfa_basligi = 'Liderlik Tablosu';
$aktif_sayfa = 'liderlik';
require 'includes/header.php';
?>

<section class="sayfa-ust">
    <div class="kapsayici">
        <h1><?= ikon('yildiz', 28) ?> Liderlik Tablosu</h1>
        <p>Şehrine en çok katkı veren vatandaşlar. Destek: +15 KentPuan. Çözüm operatör tarafından onaylanınca ihbar sahibine: +10 (fotoğraflı ihbarda +50) ve +100 çözüm puanı.</p>
    </div>
</section>

<div class="kapsayici sayfa-govde" style="max-width:860px">
    <?php if ($benim_siram): ?>
        <div class="uyari uyari-bilgi">Sizin sıranız: <strong><?= $benim_siram ?>.</strong> (<?= (int) $puanim ?> KentPuan)</div>
    <?php endif; ?>

    <div class="tablo-kutu kart" style="padding:0">
        <table class="tablo liderlik">
            <tr><th>Sıra</th><th>Vatandaş</th><th>Mahalle</th><th>İhbar</th><th>Destek</th><th class="sag">KentPuan</th></tr>
            <?php foreach ($liste as $sira => $v): ?>
                <tr class="<?= $v['id'] == $oturum['id'] ? 'benim' : '' ?>">
                    <td><span class="sira sira-<?= $sira + 1 ?>"><?= $sira + 1 ?></span></td>
                    <td><?= $v['id'] == $oturum['id'] ? e($v['ad_soyad']) . ' (siz)' : e(maskele($v['ad_soyad'])) ?></td>
                    <td><?= e($v['mahalle'] ?? '-') ?></td>
                    <td><?= $v['ihbar'] ?></td>
                    <td><?= $v['destek'] ?></td>
                    <td class="sag"><strong><?= $v['kent_puan'] ?></strong></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
