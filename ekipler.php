<?php
require_once 'includes/baslangic.php';

$oturum = yetki_kontrol(['admin', 'operator']);

$ekipler = satirlar_getir(
    "SELECT e.*, k.ad AS kategori, k.renk, u.ad_soyad AS sef,
            (SELECT COUNT(*) FROM sevkler s WHERE s.ekip_id = e.id AND s.tamamlandi = 0) AS acik_is,
            (SELECT COUNT(*) FROM sevkler s WHERE s.ekip_id = e.id AND s.tamamlandi = 1) AS biten_is
     FROM ekipler e
     JOIN kategoriler k ON k.id = e.kategori_id
     LEFT JOIN kullanicilar u ON u.id = e.sef_id
     ORDER BY e.ekip_kodu"
);

$sayilar = ['Müsait' => 0, 'Görevde' => 0, 'Bakımda' => 0];
foreach ($ekipler as $e) {
    $sayilar[$e['durum']]++;
}

$sayfa_basligi = 'Ekipler';
$aktif_sayfa = 'ekipler';
require 'includes/header.php';
?>

<section class="sayfa-ust">
    <div class="kapsayici sayfa-ust-ic">
        <div>
            <h1>Saha Ekipleri</h1>
            <p>Belediye saha ekiplerini, araçlarını ve şeflerini yönetin.</p>
        </div>
        <a href="ekip_form.php" class="buton buton-vurgu"><?= ikon('arti', 18) ?> Yeni Ekip</a>
    </div>
</section>

<div class="kapsayici sayfa-govde">
    <?php mesajlari_goster(); ?>

    <div class="izgara izgara-3 bosluk-alt">
        <div class="kart istatistik istatistik-kart" style="--renk:#16a34a">
            <div class="istatistik-ikon"><?= ikon('onay', 22) ?></div>
            <div><strong><?= $sayilar['Müsait'] ?></strong><span>Müsait</span></div>
        </div>
        <div class="kart istatistik istatistik-kart" style="--renk:#2563eb">
            <div class="istatistik-ikon"><?= ikon('kamyon', 22) ?></div>
            <div><strong><?= $sayilar['Görevde'] ?></strong><span>Görevde</span></div>
        </div>
        <div class="kart istatistik istatistik-kart" style="--renk:#64748b">
            <div class="istatistik-ikon"><?= ikon('uyari', 22) ?></div>
            <div><strong><?= $sayilar['Bakımda'] ?></strong><span>Bakımda</span></div>
        </div>
    </div>

    <div class="tablo-kutu kart" style="padding:0">
        <table class="tablo">
            <tr><th>Ekip</th><th>Uzmanlık</th><th>Şef</th><th>Plaka / Telefon</th><th>Durum</th><th>İşler</th><th class="sag">İşlemler</th></tr>
            <?php foreach ($ekipler as $e): ?>
                <tr>
                    <td><strong><?= e($e['ekip_kodu']) ?></strong><small><?= e($e['ad']) ?></small></td>
                    <td><span class="renk-kutu" style="background:<?= e($e['renk']) ?>"></span><?= e($e['kategori']) ?></td>
                    <td><?= e($e['sef'] ?? 'Atanmadı') ?></td>
                    <td><?= e($e['plaka']) ?><small><?= e($e['telefon'] != '' ? $e['telefon'] : '-') ?></small></td>
                    <td><?= ekip_durum_etiketi($e['durum']) ?></td>
                    <td><?= $e['acik_is'] ?> açık<small><?= $e['biten_is'] ?> tamamlanan</small></td>
                    <td>
                        <div class="islemler" style="justify-content:flex-end">
                            <a href="ekip_form.php?id=<?= $e['id'] ?>" class="buton buton-gri buton-ikon" title="Düzenle"><?= ikon('duzenle', 16) ?></a>
                            <?php if ($oturum['rol'] == 'admin'): ?>
                                <form action="ekip_sil.php" method="post" data-onay="<?= e($e['ekip_kodu']) ?> ekibi silinsin mi?">
                                    <input type="hidden" name="id" value="<?= $e['id'] ?>">
                                    <button type="submit" class="buton buton-tehlike buton-ikon" title="Sil"><?= ikon('sil', 16) ?></button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
