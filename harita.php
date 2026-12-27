<?php
require_once 'includes/baslangic.php';

$oturum = giris_zorunlu();

$kategoriler = satirlar_getir("SELECT id, ad, renk FROM kategoriler ORDER BY id");
$ilceler = satirlar_getir("SELECT DISTINCT ilce FROM mahalleler ORDER BY ilce");
$durum_secenekleri = ['acik' => 'Açık ihbarlar', 'cozulen' => 'Çözülen ihbarlar', 'tumu' => 'Tümü'];

$durum = $_GET['durum'] ?? 'acik';
if (!isset($durum_secenekleri[$durum])) {
    $durum = 'acik';
}
$ilce = $_GET['ilce'] ?? '';

// Sayfa ilk açıldığında (form gönderilmemişse) tüm kategoriler seçili gelir
$secili_kategoriler = [];
foreach ($kategoriler as $k) {
    if (!isset($_GET['filtre']) || in_array($k['id'], $_GET['kategori'] ?? [])) {
        $secili_kategoriler[] = $k['id'];
    }
}

// Durum ve ilçeye göre koşullar (iptal edilenler haritada gösterilmez)
$kosullar = ["i.durum NOT IN ('İptal', 'Onay Bekliyor')"];
$parametreler = [];
if ($durum == 'acik') {
    $kosullar[] = "i.durum <> 'Çözüldü'";
} elseif ($durum == 'cozulen') {
    $kosullar[] = "i.durum = 'Çözüldü'";
}
if ($ilce != '') {
    $kosullar[] = 'm.ilce = ?';
    $parametreler[] = $ilce;
}

$ihbarlar = satirlar_getir(
    "SELECT i.id, i.takip_no, i.baslik, i.durum, i.oncelik, i.enlem, i.boylam, i.kategori_id,
            k.ad AS kategori, k.renk
     FROM ihbarlar i
     JOIN kategoriler k ON k.id = i.kategori_id
     JOIN mahalleler m ON m.id = i.mahalle_id
     WHERE " . implode(' AND ', $kosullar),
    $parametreler
);

// Saha şefi yalnızca ekibine atanan ihbarın detayını açabilir
$atanan_ihbarlar = [];
if ($oturum['rol'] == 'saha') {
    foreach (satirlar_getir("SELECT s.ihbar_id FROM sevkler s JOIN ekipler e ON e.id = s.ekip_id WHERE e.sef_id = ?", [$oturum['id']]) as $s) {
        $atanan_ihbarlar[] = $s['ihbar_id'];
    }
}

// Haritaya gidecek veriyi hazırlıyoruz, sayaçları da aynı döngüde buluyoruz
$harita_verisi = [];
$sayilar = [];
foreach ($ihbarlar as $i) {
    $sayilar[$i['kategori_id']] = ($sayilar[$i['kategori_id']] ?? 0) + 1;
    if (!in_array($i['kategori_id'], $secili_kategoriler)) {
        continue;
    }

    $link = 'ihbar_detay.php?id=' . $i['id'];
    if ($oturum['rol'] == 'saha' && !in_array($i['id'], $atanan_ihbarlar)) {
        $link = '';
    }

    $harita_verisi[] = [
        'enlem' => (float) $i['enlem'],
        'boylam' => (float) $i['boylam'],
        'renk' => $i['renk'],
        'takip_no' => e($i['takip_no']),
        'kategori' => e($i['kategori']),
        'baslik' => e($i['baslik']),
        'durum_etiketi' => durum_etiketi($i['durum']),
        'oncelik_etiketi' => oncelik_etiketi($i['oncelik']),
        'link' => $link,
    ];
}

$sayfa_basligi = 'İhbar Haritası';
$aktif_sayfa = 'harita';
require 'includes/header.php';
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<section class="sayfa-ust">
    <div class="kapsayici">
        <h1>İhbar Haritası</h1>
        <p>İhbarlar konumlarına göre harita üzerinde. Renkler kategoriyi gösterir.</p>
    </div>
</section>

<div class="kapsayici sayfa-govde">
    <div class="izgara harita-duzen">
        <form class="kart harita-filtre" method="get">
            <input type="hidden" name="filtre" value="1">
            <h3>Kategoriler</h3>
            <?php foreach ($kategoriler as $k): ?>
                <label class="harita-kategori">
                    <input type="checkbox" name="kategori[]" value="<?= $k['id'] ?>" <?= in_array($k['id'], $secili_kategoriler) ? 'checked' : '' ?> onchange="this.form.submit()">
                    <i style="background:<?= e($k['renk']) ?>"></i>
                    <?= e($k['ad']) ?>
                    <small><?= $sayilar[$k['id']] ?? 0 ?></small>
                </label>
            <?php endforeach; ?>

            <div class="form-satir">
                <label for="durum">Durum</label>
                <select id="durum" name="durum" onchange="this.form.submit()">
                    <?php foreach ($durum_secenekleri as $kod => $ad): ?>
                        <option value="<?= $kod ?>" <?= secili($kod, $durum) ?>><?= $ad ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-satir">
                <label for="ilce_filtre">İlçe</label>
                <select id="ilce_filtre" name="ilce" onchange="this.form.submit()">
                    <option value="">Tümü</option>
                    <?php foreach ($ilceler as $il): ?>
                        <option <?= secili($il['ilce'], $ilce) ?>><?= e($il['ilce']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <noscript><button type="submit" class="buton buton-tam">Göster</button></noscript>

            <?php if ($oturum['rol'] == 'vatandas'): ?>
                <div class="uyari uyari-bilgi" style="margin:16px 0 0">Yeni ihbar açarken konumu <a href="ihbar_olustur.php">İhbar Oluştur</a> sayfasındaki haritadan seçebilirsiniz.</div>
            <?php else: ?>
                <div class="uyari uyari-bilgi" style="margin:16px 0 0">İşaretin üzerine tıklayınca ihbarın özeti açılır.</div>
            <?php endif; ?>
        </form>

        <div class="kart harita-kutu">
            <div id="ihbar-haritasi" class="harita harita-buyuk"></div>
            <span class="harita-ozet"><?= count($harita_verisi) ?> ihbar gösteriliyor<?= $ilce ? ' · ' . e($ilce) : '' ?></span>
        </div>
    </div>
</div>

<script>
    var haritaIhbarlari = <?= json_encode($harita_verisi, JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/js/harita.js?v=2"></script>

<?php require 'includes/footer.php'; ?>
