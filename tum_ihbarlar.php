<?php
require_once 'includes/baslangic.php';

$oturum = aktif_kullanici();
$kategoriler = satirlar_getir("SELECT id, ad FROM kategoriler ORDER BY ad");
$durumlar = ['Bekliyor', 'Ekip Yolda', 'Çalışılıyor', 'Çözüm Onayı Bekliyor', 'Çözüldü'];

$filtre = [
    'ara' => trim($_GET['ara'] ?? ''),
    'kategori_id' => $_GET['kategori_id'] ?? '',
    'mahalle_id' => $_GET['mahalle_id'] ?? '',
    'durum' => $_GET['durum'] ?? '',
];

// İptal edilen ihbarlar herkese açık listede gösterilmez
$kosullar = ["i.durum NOT IN ('İptal', 'Onay Bekliyor')"];
$parametreler = [];
if ($filtre['ara'] != '') {
    $kosullar[] = '(i.baslik LIKE ? OR i.takip_no LIKE ?)';
    $parametreler[] = '%' . $filtre['ara'] . '%';
    $parametreler[] = '%' . $filtre['ara'] . '%';
}
if ($filtre['kategori_id'] != '') {
    $kosullar[] = 'i.kategori_id = ?';
    $parametreler[] = (int) $filtre['kategori_id'];
}
if ($filtre['mahalle_id'] != '') {
    $kosullar[] = 'i.mahalle_id = ?';
    $parametreler[] = (int) $filtre['mahalle_id'];
}
if (in_array($filtre['durum'], $durumlar)) {
    $kosullar[] = 'i.durum = ?';
    $parametreler[] = $filtre['durum'];
}
$where = ' WHERE ' . implode(' AND ', $kosullar);

// Önce toplam sayı, sonra o sayfadaki kayıtlar
$toplam = deger_getir("SELECT COUNT(*) FROM ihbarlar i" . $where, $parametreler);
$sayfalama = sayfalama($toplam, 10);

$ihbarlar = satirlar_getir(
    "SELECT i.id, i.takip_no, i.baslik, i.durum, i.oncelik, i.olusturma_tarihi, i.kullanici_id,
            k.ad AS kategori, m.ad AS mahalle, m.ilce, u.ad_soyad AS bildiren,
            (SELECT COUNT(*) FROM destekler d WHERE d.ihbar_id = i.id) AS destek
     FROM ihbarlar i
     JOIN kategoriler k ON k.id = i.kategori_id
     JOIN mahalleler m ON m.id = i.mahalle_id
     JOIN kullanicilar u ON u.id = i.kullanici_id"
    . $where
    . " ORDER BY i.olusturma_tarihi DESC"
    . " LIMIT " . $sayfalama['limit'] . " OFFSET " . $sayfalama['offset'],
    $parametreler
);

$sayfa_basligi = 'Tüm İhbarlar';
$aktif_sayfa = 'tum';
require 'includes/header.php';
?>

<section class="sayfa-ust">
    <div class="kapsayici">
        <h1>Tüm İhbarlar</h1>
        <p>Şehirde bildirilen sorunlar. Kişisel bilgiler gizlenmiştir.</p>
    </div>
</section>

<div class="kapsayici sayfa-govde">
    <?php mesajlari_goster(); ?>

    <?php if (!$oturum): ?>
        <div class="uyari uyari-bilgi">Bir ihbara destek vermek veya yorum yazmak için <a href="giris.php">giriş yapın</a>.</div>
    <?php endif; ?>

    <form class="kart filtre-cubugu" method="get">
        <div class="form-satir" style="flex:2">
            <label for="ara">Ara</label>
            <input type="text" id="ara" name="ara" value="<?= e($filtre['ara']) ?>" placeholder="Başlık veya takip no">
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
            <label for="mahalle_id">Mahalle</label>
            <select id="mahalle_id" name="mahalle_id">
                <option value="">Tümü</option>
                <?= mahalle_secenekleri($filtre['mahalle_id']) ?>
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
        <button type="submit" class="buton"><?= ikon('filtre', 16) ?> Filtrele</button>
        <a href="tum_ihbarlar.php" class="buton buton-gri">Temizle</a>
    </form>

    <p style="color:var(--yazi-soluk)"><?= $toplam ?> ihbar bulundu.</p>

    <div class="tablo-kutu kart" style="padding:0">
        <table class="tablo">
            <tr><th>İhbar</th><th>Konum</th><th>Bildiren</th><th>Durum</th><th>Destek</th><th>Tarih</th></tr>
            <?php foreach ($ihbarlar as $i):
                // Vatandaş ve personel detay sayfasını, diğerleri takip sorgusunu açar
                if ($oturum && $oturum['rol'] != 'saha') {
                    $adres = 'ihbar_detay.php?id=' . $i['id'];
                } else {
                    $adres = 'ihbar_sorgula.php?takip_no=' . urlencode($i['takip_no']);
                }
                $kendi_ihbari = $oturum && $oturum['id'] == $i['kullanici_id'];
            ?>
                <tr>
                    <td>
                        <a href="<?= e($adres) ?>"><strong><?= e($i['baslik']) ?></strong></a>
                        <small><?= e($i['takip_no']) ?> · <?= e($i['kategori']) ?></small>
                    </td>
                    <td><?= e($i['mahalle']) ?><small><?= e($i['ilce']) ?></small></td>
                    <td><?= $kendi_ihbari ? 'Siz' : e(maskele($i['bildiren'])) ?></td>
                    <td><?= durum_etiketi($i['durum']) ?></td>
                    <td><?= ikon('kisiler', 14) ?> <?= $i['destek'] ?></td>
                    <td><?= tarih_tr($i['olusturma_tarihi'], false) ?><small><?= ne_zaman($i['olusturma_tarihi']) ?></small></td>
                </tr>
            <?php endforeach; ?>
            <?php if (count($ihbarlar) == 0): ?>
                <tr><td colspan="6" class="bos-durum">Aramanıza uygun ihbar bulunamadı.</td></tr>
            <?php endif; ?>
        </table>
    </div>

    <?php sayfa_linkleri($sayfalama); ?>
</div>

<?php require 'includes/footer.php'; ?>
