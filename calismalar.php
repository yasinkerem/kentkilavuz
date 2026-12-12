<?php
require_once 'includes/baslangic.php';

$oturum = yetki_kontrol(['admin', 'operator']);

$durumlar = ['Planlandı', 'Devam Ediyor', 'Tamamlandı'];
$ilceler = satirlar_getir("SELECT DISTINCT ilce FROM mahalleler ORDER BY ilce");

$filtre = [
    'durum' => $_GET['durum'] ?? '',
    'ilce' => $_GET['ilce'] ?? '',
];

$kosullar = [];
$parametreler = [];
if (in_array($filtre['durum'], $durumlar)) {
    $kosullar[] = 'c.durum = ?';
    $parametreler[] = $filtre['durum'];
}
if ($filtre['ilce'] != '') {
    $kosullar[] = 'm.ilce = ?';
    $parametreler[] = $filtre['ilce'];
}
$where = count($kosullar) > 0 ? ' WHERE ' . implode(' AND ', $kosullar) : '';

$toplam = deger_getir("SELECT COUNT(*) FROM calismalar c JOIN mahalleler m ON m.id = c.mahalle_id" . $where, $parametreler);
$sayfalama = sayfalama($toplam, 10);

// En yakın tarihli çalışmalar önce
$calismalar = satirlar_getir(
    "SELECT c.*, m.ad AS mahalle, m.ilce, u.ad_soyad AS ekleyen
     FROM calismalar c
     JOIN mahalleler m ON m.id = c.mahalle_id
     JOIN kullanicilar u ON u.id = c.ekleyen_id"
    . $where
    . " ORDER BY FIELD(c.durum, 'Devam Ediyor', 'Planlandı', 'Tamamlandı'), c.baslangic"
    . " LIMIT " . $sayfalama['limit'] . " OFFSET " . $sayfalama['offset'],
    $parametreler
);

$sayfa_basligi = 'Çalışma Takvimi';
$aktif_sayfa = 'calismalar';
require 'includes/header.php';
?>

<section class="sayfa-ust">
    <div class="kapsayici sayfa-ust-ic">
        <div>
            <h1>Belediye Çalışma Takvimi</h1>
            <p>Su kesintisi, asfalt, budama gibi planlı çalışmaları ekleyin ve güncelleyin.</p>
        </div>
        <a href="calisma_form.php" class="buton buton-vurgu"><?= ikon('arti', 18) ?> Yeni Çalışma</a>
    </div>
</section>

<div class="kapsayici sayfa-govde">
    <?php mesajlari_goster(); ?>

    <form class="kart filtre-cubugu" method="get">
        <div class="form-satir">
            <label for="durum">Durum</label>
            <select id="durum" name="durum">
                <option value="">Tümü</option>
                <?php foreach ($durumlar as $d): ?>
                    <option <?= secili($d, $filtre['durum']) ?>><?= $d ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-satir">
            <label for="ilce_filtre">İlçe</label>
            <select id="ilce_filtre" name="ilce">
                <option value="">Tümü</option>
                <?php foreach ($ilceler as $i): ?>
                    <option <?= secili($i['ilce'], $filtre['ilce']) ?>><?= e($i['ilce']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="buton"><?= ikon('filtre', 16) ?> Filtrele</button>
        <a href="calismalar.php" class="buton buton-gri">Temizle</a>
    </form>

    <p style="color:var(--yazi-soluk)"><?= $toplam ?> çalışma bulundu.</p>

    <div class="tablo-kutu kart" style="padding:0">
        <table class="tablo">
            <tr><th>Çalışma</th><th>Konum</th><th>Tarih</th><th>Durum</th><th class="sag">İşlemler</th></tr>
            <?php foreach ($calismalar as $c): ?>
                <tr>
                    <td>
                        <strong><?= e($c['baslik']) ?></strong>
                        <small><?= e($c['sorumlu_birim']) ?> · Ekleyen: <?= e($c['ekleyen']) ?></small>
                    </td>
                    <td><?= e($c['mahalle']) ?><small><?= e($c['ilce']) ?></small></td>
                    <td><?= tarih_tr($c['baslangic'], false) ?><small><?= $c['baslangic'] == $c['bitis'] ? 'Tek gün' : tarih_tr($c['bitis'], false) . ' bitiş' ?></small></td>
                    <td><?= calisma_etiketi($c['durum']) ?></td>
                    <td>
                        <div class="islemler" style="justify-content:flex-end">
                            <?php if ($c['durum'] != 'Tamamlandı'): ?>
                                <a href="calisma_form.php?id=<?= $c['id'] ?>" class="buton buton-gri buton-ikon" title="Düzenle"><?= ikon('duzenle', 16) ?></a>
                            <?php endif; ?>
                            <form action="calisma_sil.php" method="post" data-onay="Bu çalışma silinsin mi?">
                                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                                <button type="submit" class="buton buton-tehlike buton-ikon" title="Sil"><?= ikon('sil', 16) ?></button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (count($calismalar) == 0): ?>
                <tr><td colspan="5" class="bos-durum">Kayıtlı çalışma bulunamadı.</td></tr>
            <?php endif; ?>
        </table>
    </div>

    <?php sayfa_linkleri($sayfalama); ?>
</div>

<?php require 'includes/footer.php'; ?>
