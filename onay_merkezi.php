<?php
require_once 'includes/baslangic.php';

$oturum = yetki_kontrol(['admin', 'operator']);

// Yorum onayı ve reddi
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $yorum_id = (int) ($_POST['yorum_id'] ?? 0);
    $islem = $_POST['islem'] ?? '';
    $yorum = satir_getir("SELECT id FROM yorumlar WHERE id = ? AND durum = 'Onay Bekliyor'", [$yorum_id]);

    if (!$yorum) {
        mesaj_ekle('hata', 'Yorum bulunamadı ya da zaten işlenmiş.');
    } elseif ($islem == 'onayla') {
        sorgu("UPDATE yorumlar SET durum = 'Yayında' WHERE id = ?", [$yorum_id]);
        mesaj_ekle('basari', 'Yorum yayınlandı.');
    } elseif ($islem == 'reddet') {
        sorgu("UPDATE yorumlar SET durum = 'Reddedildi' WHERE id = ?", [$yorum_id]);
        mesaj_ekle('basari', 'Yorum reddedildi.');
    }
    yonlendir('onay_merkezi.php#yorumlar');
}

$yeni_ihbarlar = satirlar_getir(
    "SELECT i.id, i.takip_no, i.baslik, i.oncelik, i.olusturma_tarihi, k.ad AS kategori, m.ad AS mahalle,
            (SELECT COUNT(*) FROM ihbar_fotolari f WHERE f.ihbar_id = i.id) AS foto_sayisi
     FROM ihbarlar i
     JOIN kategoriler k ON k.id = i.kategori_id
     JOIN mahalleler m ON m.id = i.mahalle_id
     WHERE i.durum = 'Onay Bekliyor'
     ORDER BY FIELD(i.oncelik, 'Acil', 'Yüksek', 'Normal', 'Düşük'), i.olusturma_tarihi"
);

$cozumler = satirlar_getir(
    "SELECT i.id, i.takip_no, i.baslik, s.cozum_notu, s.tamamlanma_tarihi, e.ekip_kodu
     FROM ihbarlar i
     JOIN sevkler s ON s.ihbar_id = i.id AND s.tamamlandi = 1
     JOIN ekipler e ON e.id = s.ekip_id
     WHERE i.durum = 'Çözüm Onayı Bekliyor'
     ORDER BY s.tamamlanma_tarihi"
);

$yorumlar = satirlar_getir(
    "SELECT y.id, y.metin, y.tarih, i.id AS ihbar_id, i.takip_no, u.ad_soyad
     FROM yorumlar y
     JOIN ihbarlar i ON i.id = y.ihbar_id
     JOIN kullanicilar u ON u.id = y.kullanici_id
     WHERE y.durum = 'Onay Bekliyor'
     ORDER BY y.tarih"
);

$sayfa_basligi = 'Onay Merkezi';
$aktif_sayfa = 'onay';
require 'includes/header.php';
?>

<section class="sayfa-ust">
    <div class="kapsayici">
        <h1>Onay Merkezi</h1>
        <p>Yeni ihbarları, saha ekibinin çözüm bildirimlerini ve vatandaş yorumlarını buradan onaylayın.</p>
    </div>
</section>

<div class="kapsayici sayfa-govde">
    <?php mesajlari_goster(); ?>

    <div class="kart bosluk-alt" id="ihbarlar">
        <h3>Onay bekleyen ihbarlar (<?= count($yeni_ihbarlar) ?>)</h3>
        <?php if (count($yeni_ihbarlar) == 0): ?>
            <p style="color:var(--yazi-soluk);margin:0">Onay bekleyen ihbar yok.</p>
        <?php endif; ?>
        <?php foreach ($yeni_ihbarlar as $i): ?>
            <div class="yorum">
                <div style="flex:1">
                    <a href="ihbar_detay.php?id=<?= $i['id'] ?>"><strong><?= e($i['baslik']) ?></strong></a> <?= oncelik_etiketi($i['oncelik']) ?>
                    <div class="yorum-ust"><?= e($i['takip_no']) ?> · <?= e($i['kategori']) ?> · <?= e($i['mahalle']) ?> · <?= $i['foto_sayisi'] ?> fotoğraf · <?= ne_zaman($i['olusturma_tarihi']) ?></div>
                </div>
                <a href="ihbar_detay.php?id=<?= $i['id'] ?>" class="buton buton-kucuk">İncele</a>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="kart bosluk-alt" id="cozumler">
        <h3>Çözüm onayı bekleyenler (<?= count($cozumler) ?>)</h3>
        <?php if (count($cozumler) == 0): ?>
            <p style="color:var(--yazi-soluk);margin:0">Çözüm onayı bekleyen ihbar yok.</p>
        <?php endif; ?>
        <?php foreach ($cozumler as $c): ?>
            <div class="yorum">
                <div style="flex:1">
                    <a href="ihbar_detay.php?id=<?= $c['id'] ?>"><strong><?= e($c['baslik']) ?></strong></a>
                    <div class="yorum-ust"><?= e($c['takip_no']) ?> · <?= e($c['ekip_kodu']) ?> · <?= ne_zaman($c['tamamlanma_tarihi']) ?></div>
                    <p><?= e($c['cozum_notu']) ?></p>
                </div>
                <a href="ihbar_detay.php?id=<?= $c['id'] ?>" class="buton buton-kucuk">İncele</a>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="kart" id="yorumlar">
        <h3>Onay bekleyen yorumlar (<?= count($yorumlar) ?>)</h3>
        <?php if (count($yorumlar) == 0): ?>
            <p style="color:var(--yazi-soluk);margin:0">Onay bekleyen yorum yok.</p>
        <?php endif; ?>
        <?php foreach ($yorumlar as $y): ?>
            <div class="yorum">
                <div style="flex:1">
                    <strong><?= e($y['ad_soyad']) ?></strong>
                    <div class="yorum-ust"><a href="ihbar_detay.php?id=<?= $y['ihbar_id'] ?>"><?= e($y['takip_no']) ?></a> · <?= ne_zaman($y['tarih']) ?></div>
                    <p><?= nl2br(e($y['metin'])) ?></p>
                </div>
                <form method="post" class="islemler">
                    <input type="hidden" name="yorum_id" value="<?= $y['id'] ?>">
                    <button type="submit" name="islem" value="onayla" class="buton buton-kucuk">Yayınla</button>
                    <button type="submit" name="islem" value="reddet" class="buton buton-gri buton-kucuk">Reddet</button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
