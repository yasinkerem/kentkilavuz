<?php
require_once 'includes/baslangic.php';

$oturum = yetki_kontrol(['admin', 'operator']);

$kategoriler = satirlar_getir("SELECT id, ad FROM kategoriler ORDER BY ad");
$ilceler = satirlar_getir("SELECT DISTINCT ilce FROM mahalleler ORDER BY ilce");
$ekipler = satirlar_getir("SELECT id, ekip_kodu, ad FROM ekipler ORDER BY ekip_kodu");

// Filtreler ortak dosyada: $filtre, $where, $from, $parametreler, $uyari
require 'includes/rapor_filtreleri.php';

// Özet: toplam, çözülen, iptal ve ortalama çözüm süresi (saat)
// Filtrelere bir koşul daha eklemek için WHERE ya da AND ile devam edilir
if ($where == '') {
    $ek_kosul = ' WHERE ';
} else {
    $ek_kosul = $where . ' AND ';
}
$ozet = [
    'toplam' => deger_getir("SELECT COUNT(*)" . $from . $where, $parametreler),
    'cozulen' => deger_getir("SELECT COUNT(*)" . $from . $ek_kosul . "i.durum = 'Çözüldü'", $parametreler),
    'iptal' => deger_getir("SELECT COUNT(*)" . $from . $ek_kosul . "i.durum = 'İptal'", $parametreler),
    'ort_sure' => deger_getir("SELECT AVG(TIMESTAMPDIFF(HOUR, i.olusturma_tarihi, i.cozum_tarihi))" . $from . $ek_kosul . "i.durum = 'Çözüldü'", $parametreler),
];
$gecerli = $ozet['toplam'] - $ozet['iptal'];
$cozum_orani = $gecerli > 0 ? round($ozet['cozulen'] * 100 / $gecerli) : 0;

$en_cok_mahalle = satir_getir(
    "SELECT m.ad, COUNT(*) AS sayi" . $from . $where . " GROUP BY m.id ORDER BY sayi DESC LIMIT 1",
    $parametreler
);

$satirlar = satirlar_getir(
    "SELECT i.id, i.takip_no, i.baslik, i.durum, i.olusturma_tarihi, i.cozum_tarihi,
            k.ad AS kategori, m.ad AS mahalle, m.ilce,
            TIMESTAMPDIFF(HOUR, i.olusturma_tarihi, i.cozum_tarihi) AS sure"
    . $from . $where . " ORDER BY i.olusturma_tarihi DESC",
    $parametreler
);

$sayfa_basligi = 'Raporlar';
$aktif_sayfa = 'raporlar';
require 'includes/header.php';
?>

<section class="sayfa-ust">
    <div class="kapsayici">
        <h1>Raporlar ve Analiz</h1>
        <p>İhbarları tarih, konum, kategori, durum ve ekibe göre filtreleyip özetleyin.</p>
    </div>
</section>

<div class="kapsayici sayfa-govde">
    <?php if ($uyari): ?>
        <div class="uyari uyari-hata"><?= e($uyari) ?></div>
    <?php endif; ?>

    <form class="kart filtre-cubugu" method="get">
        <div class="form-satir">
            <label for="baslangic">Başlangıç</label>
            <input type="date" id="baslangic" name="baslangic" value="<?= e($filtre['baslangic']) ?>">
        </div>
        <div class="form-satir">
            <label for="bitis">Bitiş</label>
            <input type="date" id="bitis" name="bitis" value="<?= e($filtre['bitis']) ?>">
        </div>
        <div class="form-satir">
            <label for="ilce_filtre">İlçe</label>
            <select id="ilce_filtre" name="ilce">
                <option value="">Tümü</option>
                <?php foreach ($ilceler as $il): ?>
                    <option <?= secili($il['ilce'], $filtre['ilce']) ?>><?= e($il['ilce']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-satir">
            <label for="mahalle_filtre">Mahalle</label>
            <select id="mahalle_filtre" name="mahalle_id">
                <option value="">Tümü</option>
                <?= mahalle_secenekleri($filtre['mahalle_id']) ?>
            </select>
        </div>
        <div class="form-satir">
            <label for="kategori_id">Kategori</label>
            <select id="kategori_id" name="kategori_id">
                <option value="">Tümü</option>
                <?php foreach ($kategoriler as $k): ?>
                    <option value="<?= $k['id'] ?>" <?= secili($k['id'], $filtre['kategori_id']) ?>><?= e($k['ad']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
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
            <label for="ekip_id">Ekip</label>
            <select id="ekip_id" name="ekip_id">
                <option value="">Tümü</option>
                <?php foreach ($ekipler as $ek): ?>
                    <option value="<?= $ek['id'] ?>" <?= secili($ek['id'], $filtre['ekip_id']) ?>><?= e($ek['ekip_kodu']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="buton">Raporla</button>
        <a href="rapor_csv.php?<?= e(http_build_query($filtre)) ?>" class="buton buton-cizgili">CSV İndir</a>
        <button type="button" class="buton buton-gri" onclick="window.print()">Yazdır</button>
        <a href="raporlar.php" class="buton buton-gri">Temizle</a>
    </form>

    <div class="izgara izgara-4 bosluk-alt">
        <div class="kart istatistik istatistik-kart" style="--renk:#0f5ea8">
            <div class="istatistik-ikon">&Sigma;</div>
            <div><strong><?= (int) $ozet['toplam'] ?></strong><span>İhbar</span></div>
        </div>
        <div class="kart istatistik istatistik-kart" style="--renk:#16a34a">
            <div class="istatistik-ikon">%</div>
            <div><strong>%<?= $cozum_orani ?></strong><span>Çözüm oranı</span></div>
        </div>
        <div class="kart istatistik istatistik-kart" style="--renk:#d97706">
            <div class="istatistik-ikon"><?= ikon('saat', 22) ?></div>
            <div><strong><?= $ozet['ort_sure'] !== null ? round($ozet['ort_sure']) . ' sa' : '-' ?></strong><span>Ort. çözüm süresi</span></div>
        </div>
        <div class="kart istatistik istatistik-kart" style="--renk:#7c3aed">
            <div class="istatistik-ikon"><?= ikon('yildiz', 22) ?></div>
            <div><strong><?= $en_cok_mahalle ? e($en_cok_mahalle['ad']) : '-' ?></strong><span>En çok ihbar</span></div>
        </div>
    </div>

    <?php require 'includes/rapor_grafikleri.php'; ?>

    <div class="tablo-kutu kart" style="padding:0">
        <table class="tablo">
            <tr><th>Takip No</th><th>Kategori</th><th>Mahalle</th><th>Durum</th><th>Açılış</th><th>Çözüm</th><th>Süre</th></tr>
            <?php foreach ($satirlar as $s): ?>
                <tr>
                    <td><a href="ihbar_detay.php?id=<?= $s['id'] ?>"><?= e($s['takip_no']) ?></a><small><?= e($s['baslik']) ?></small></td>
                    <td><?= e($s['kategori']) ?></td>
                    <td><?= e($s['mahalle']) ?><small><?= e($s['ilce']) ?></small></td>
                    <td><?= durum_etiketi($s['durum']) ?></td>
                    <td><?= date('d.m.Y H:i', strtotime($s['olusturma_tarihi'])) ?></td>
                    <td><?= $s['cozum_tarihi'] ? date('d.m.Y H:i', strtotime($s['cozum_tarihi'])) : '-' ?></td>
                    <td><?= $s['sure'] !== null ? $s['sure'] . ' saat' : '-' ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (count($satirlar) == 0): ?>
                <tr><td colspan="7" class="bos-durum">Seçilen filtrelere uygun ihbar bulunamadı.</td></tr>
            <?php endif; ?>
        </table>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
