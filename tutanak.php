<?php
require_once 'includes/baslangic.php';

$oturum = giris_zorunlu();

$id = (int) ($_GET['id'] ?? 0);
$ihbar = satir_getir(
    "SELECT i.*, k.ad AS kategori, k.sorumlu_birim, m.ad AS mahalle, m.ilce,
            u.ad_soyad AS bildiren, u.telefon AS bildiren_telefon
     FROM ihbarlar i
     JOIN kategoriler k ON k.id = i.kategori_id
     JOIN mahalleler m ON m.id = i.mahalle_id
     JOIN kullanicilar u ON u.id = i.kullanici_id
     WHERE i.id = ?",
    [$id]
);

// Tutanağı ihbarın sahibi, personel ve atanan saha şefi görebilir
if (!$ihbar || !ihbari_gorebilir_mi($ihbar, $oturum)) {
    http_response_code(404);
    require '404.php';
    exit;
}

$sevkler = satirlar_getir(
    "SELECT s.*, e.ekip_kodu, e.ad AS ekip, e.plaka, a.ad_soyad AS atayan, sf.ad_soyad AS sef
     FROM sevkler s
     JOIN ekipler e ON e.id = s.ekip_id
     JOIN kullanicilar a ON a.id = s.atayan_id
     LEFT JOIN kullanicilar sf ON sf.id = e.sef_id
     WHERE s.ihbar_id = ? ORDER BY s.atanma_tarihi",
    [$id]
);
$son_sevk = count($sevkler) > 0 ? end($sevkler) : null;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tutanak <?= e($ihbar['takip_no']) ?> | <?= SITE_ADI ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=2">
</head>
<body class="tutanak-sayfa">
    <div class="tutanak-araclar">
        <a href="ihbar_detay.php?id=<?= $id ?>" class="buton buton-gri">&larr; İhbara dön</a>
        <button type="button" class="buton" onclick="window.print()">Yazdır / PDF</button>
    </div>

    <div class="tutanak">
        <div class="tutanak-antet">
            <img src="assets/img/logo.svg" alt="" width="54" height="54">
            <div>
                <strong><?= SITE_ADI ?></strong>
                <span><?= SITE_SLOGAN ?></span>
            </div>
            <div class="tutanak-no">
                <span>Tutanak No</span>
                <strong><?= e($ihbar['takip_no']) ?></strong>
            </div>
        </div>

        <h1>İhbar ve Müdahale Tutanağı</h1>

        <table class="tutanak-tablo">
            <tr><th>Takip numarası</th><td><?= e($ihbar['takip_no']) ?></td><th>Durum</th><td><?= e($ihbar['durum']) ?></td></tr>
            <tr><th>Kategori</th><td><?= e($ihbar['kategori']) ?></td><th>Sorumlu birim</th><td><?= e($ihbar['sorumlu_birim']) ?></td></tr>
            <tr><th>Öncelik</th><td><?= e($ihbar['oncelik']) ?></td><th>Bildirim tarihi</th><td><?= date('d.m.Y H:i', strtotime($ihbar['olusturma_tarihi'])) ?></td></tr>
            <tr><th>Konum</th><td colspan="3"><?= e($ihbar['mahalle']) ?> Mah., <?= e($ihbar['ilce']) ?> / Manisa - <?= e($ihbar['adres'] != '' ? $ihbar['adres'] : '-') ?> (<?= $ihbar['enlem'] ?>, <?= $ihbar['boylam'] ?>)</td></tr>
            <tr><th>Bildiren</th><td colspan="3"><?= e($ihbar['bildiren']) ?><?= $oturum['rol'] != 'vatandas' && $ihbar['bildiren_telefon'] ? ' - ' . e($ihbar['bildiren_telefon']) : '' ?></td></tr>
        </table>

        <h2>Bildirilen sorun</h2>
        <p><strong><?= e($ihbar['baslik']) ?></strong></p>
        <p><?= nl2br(e($ihbar['aciklama'])) ?></p>

        <h2>Ekip ve müdahale bilgileri</h2>
        <?php if (!$son_sevk): ?>
            <p>Bu ihbara henüz ekip yönlendirilmemiştir.</p>
        <?php else: ?>
            <table class="tutanak-tablo">
                <tr><th>Ekip</th><td><?= e($son_sevk['ekip_kodu']) ?> - <?= e($son_sevk['ekip']) ?> (<?= e($son_sevk['plaka']) ?>)</td></tr>
                <tr><th>Yönlendiren</th><td><?= e($son_sevk['atayan']) ?>, <?= date('d.m.Y H:i', strtotime($son_sevk['atanma_tarihi'])) ?></td></tr>
                <tr><th>Saha şefi</th><td><?= e($son_sevk['sef'] ?? '-') ?></td></tr>
                <tr><th>Sevk notu</th><td><?= e($son_sevk['sevk_notu'] != '' ? $son_sevk['sevk_notu'] : '-') ?></td></tr>
                <tr><th>Çözüm notu</th><td><?= e($son_sevk['cozum_notu'] != '' ? $son_sevk['cozum_notu'] : 'İş henüz tamamlanmadı.') ?></td></tr>
                <tr><th>Tamamlanma</th><td><?= $son_sevk['tamamlanma_tarihi'] ? date('d.m.Y H:i', strtotime($son_sevk['tamamlanma_tarihi'])) : '-' ?></td></tr>
            </table>
            <?php if ($son_sevk['kanit_foto']): ?>
                <p><strong>Kanıt fotoğrafı:</strong></p>
                <img src="<?= e($son_sevk['kanit_foto']) ?>" alt="Kanıt fotoğrafı" class="tutanak-foto">
            <?php endif; ?>
        <?php endif; ?>

        <div class="tutanak-imzalar">
            <div><span>Operatör</span><strong><?= e($son_sevk['atayan'] ?? '') ?></strong><i>İmza</i></div>
            <div><span>Saha Şefi</span><strong><?= e($son_sevk['sef'] ?? '') ?></strong><i>İmza</i></div>
        </div>

        <p class="tutanak-alt">Bu belge <?= SITE_ADI ?> sisteminden <?= date('d.m.Y H:i') ?> tarihinde oluşturulmuştur. BİL 2119 İnternet Programcılığı 2 ders projesidir.</p>
    </div>
</body>
</html>
