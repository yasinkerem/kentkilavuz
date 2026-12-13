<?php
require_once 'includes/baslangic.php';

$oturum = yetki_kontrol(['admin', 'operator']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $ihbar_id = (int) ($_POST['ihbar_id'] ?? 0);
    $ekip_id = (int) ($_POST['ekip_id'] ?? 0);
    $sevk_notu = trim($_POST['sevk_notu'] ?? '');

    $ihbar = satir_getir("SELECT * FROM ihbarlar WHERE id = ?", [$ihbar_id]);
    $ekip = satir_getir("SELECT * FROM ekipler WHERE id = ?", [$ekip_id]);

    if (!$ihbar) {
        mesaj_ekle('hata', 'İhbar bulunamadı.');
    } elseif (in_array($ihbar['durum'], ['Çözüldü', 'İptal'])) {
        // İş kuralı 3: çözülmüş veya iptal edilmiş ihbara sevk yapılamaz
        $durum_metni = $ihbar['durum'] == 'Çözüldü' ? 'çözülmüş' : 'iptal edilmiş';
        mesaj_ekle('hata', $ihbar['takip_no'] . ' ' . $durum_metni . ' bir ihbar, ekip sevk edilemez.');
    } elseif ($ihbar['durum'] != 'Bekliyor') {
        mesaj_ekle('hata', $ihbar['takip_no'] . ' için zaten ekip yönlendirilmiş.');
    } elseif (!$ekip) {
        mesaj_ekle('hata', 'Bir ekip seçin.');
    } elseif ($ekip['durum'] != 'Müsait') {
        mesaj_ekle('hata', $ekip['ekip_kodu'] . ' şu anda müsait değil.');
    } elseif ($ekip['kategori_id'] != $ihbar['kategori_id']) {
        mesaj_ekle('hata', $ekip['ekip_kodu'] . ' bu ihbarın türünde çalışmıyor.');
    } else {
        // Üç tablo birlikte güncellenir: biri başarısız olursa hiçbiri kaydedilmez
        mysqli_begin_transaction($baglanti);
        try {
            sorgu(
                "INSERT INTO sevkler (ihbar_id, ekip_id, atayan_id, sevk_notu) VALUES (?, ?, ?, ?)",
                [$ihbar_id, $ekip_id, $oturum['id'], $sevk_notu != '' ? $sevk_notu : null]
            );
            sorgu("UPDATE ihbarlar SET durum = 'Ekip Yolda', guncelleme_tarihi = NOW() WHERE id = ?", [$ihbar_id]);
            sorgu("UPDATE ekipler SET durum = 'Görevde' WHERE id = ?", [$ekip_id]);
            mysqli_commit($baglanti);
            mesaj_ekle('basari', $ihbar['takip_no'] . ' numaralı ihbara ' . $ekip['ekip_kodu'] . ' ekibi yönlendirildi.');
        } catch (mysqli_sql_exception $hata) {
            mysqli_rollback($baglanti);
            mesaj_ekle('hata', 'Sevk kaydedilemedi, işlem geri alındı.');
        }
    }
    yonlendir('sevk.php');
}

// Sevk bekleyenler: acil olan önce, sonra eskiden yeniye
$bekleyenler = satirlar_getir(
    "SELECT i.*, k.ad AS kategori, m.ad AS mahalle
     FROM ihbarlar i
     JOIN kategoriler k ON k.id = i.kategori_id
     JOIN mahalleler m ON m.id = i.mahalle_id
     WHERE i.durum = 'Bekliyor'
     ORDER BY FIELD(i.oncelik, 'Acil', 'Yüksek', 'Normal', 'Düşük'), i.olusturma_tarihi"
);

$ekipler = satirlar_getir(
    "SELECT e.*,
            (SELECT i.takip_no FROM sevkler s JOIN ihbarlar i ON i.id = s.ihbar_id
             WHERE s.ekip_id = e.id AND s.tamamlandi = 0 LIMIT 1) AS gorev
     FROM ekipler e ORDER BY e.ekip_kodu"
);
$durum_sayilari = ['Müsait' => 0, 'Görevde' => 0, 'Bakımda' => 0];
foreach ($ekipler as $e) {
    $durum_sayilari[$e['durum']]++;
}
$oncelik_renkleri = ['Acil' => '#dc2626', 'Yüksek' => '#d97706', 'Normal' => '#2563eb', 'Düşük' => '#94a3b8'];

$sayfa_basligi = 'Ekip Sevk';
$aktif_sayfa = 'sevk';
require 'includes/header.php';
?>

<section class="sayfa-ust">
    <div class="kapsayici">
        <h1>Ekip Sevk Ekranı</h1>
        <p>Bekleyen ihbarlar uygun saha ekiplerine yönlendirilir.</p>
    </div>
</section>

<div class="kapsayici sayfa-govde">
    <?php mesajlari_goster(); ?>
    <div class="uyari uyari-bilgi">Kural: Çözülmüş veya iptal edilmiş ihbara ekip gönderilemez; yalnızca aynı kategorideki <strong>müsait</strong> ekipler listelenir.</div>

    <div class="izgara duzen-sag">
        <div>
            <h3>Sevk bekleyen ihbarlar (öncelik sırasıyla)</h3>
            <?php if (count($bekleyenler) == 0): ?>
                <div class="kart bos-durum">Sevk bekleyen ihbar yok.</div>
            <?php endif; ?>

            <?php foreach ($bekleyenler as $i):
                $uygunlar = [];
                foreach ($ekipler as $e) {
                    if ($e['kategori_id'] == $i['kategori_id'] && $e['durum'] == 'Müsait') {
                        $uygunlar[] = $e;
                    }
                }
            ?>
                <form method="post" class="kart sevk-karti bosluk-alt" id="ihbar-<?= $i['id'] ?>" style="--renk:<?= $oncelik_renkleri[$i['oncelik']] ?>">
                    <input type="hidden" name="ihbar_id" value="<?= $i['id'] ?>">
                    <div>
                        <small><?= e($i['takip_no']) ?> · <?= e($i['kategori']) ?> · <?= e($i['mahalle']) ?></small>
                        <h3><a href="ihbar_detay.php?id=<?= $i['id'] ?>"><?= e($i['baslik']) ?></a></h3>
                        <?= oncelik_etiketi($i['oncelik']) ?> <?= durum_etiketi($i['durum']) ?>
                    </div>
                    <div>
                        <label>Ekip seçimi (aynı kategori + müsait)</label>
                        <div class="sevk-satir">
                            <select name="ekip_id" <?= count($uygunlar) == 0 ? 'disabled' : '' ?>>
                                <?php if (count($uygunlar) == 0): ?>
                                    <option>Uygun müsait ekip yok</option>
                                <?php endif; ?>
                                <?php foreach ($uygunlar as $e): ?>
                                    <option value="<?= $e['id'] ?>"><?= e($e['ekip_kodu']) ?> <?= e($e['ad']) ?> (Müsait)</option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (count($uygunlar) == 0): ?>
                                <button type="button" class="buton buton-gri" disabled>Bekle</button>
                            <?php else: ?>
                                <button type="submit" class="buton">Sevk Et</button>
                            <?php endif; ?>
                        </div>
                        <input type="text" name="sevk_notu" maxlength="255" placeholder="Sevk notu (isteğe bağlı)">
                    </div>
                </form>
            <?php endforeach; ?>
        </div>

        <aside class="kart">
            <div class="kart-baslik">
                <h3>Ekip durum tahtası</h3>
                <a href="ekipler.php">Ekipler</a>
            </div>
            <?php foreach ($ekipler as $e): ?>
                <div class="yorum">
                    <div style="flex:1">
                        <strong><?= e($e['ekip_kodu']) ?></strong> - <?= e($e['ad']) ?>
                        <div class="yorum-ust"><?= $e['gorev'] ? 'Görevde: ' . e($e['gorev']) : ($e['durum'] == 'Bakımda' ? 'Bakımda' : 'Göreve hazır') ?></div>
                    </div>
                    <?= ekip_durum_etiketi($e['durum']) ?>
                </div>
            <?php endforeach; ?>
            <?php foreach ($durum_sayilari as $durum => $sayi): ?>
                <div class="cubuk-satir" style="--renk:<?= $durum == 'Müsait' ? '#16a34a' : ($durum == 'Görevde' ? '#2563eb' : '#94a3b8') ?>;margin-top:12px">
                    <span><?= $durum ?></span>
                    <div class="cubuk"><i style="width:<?= count($ekipler) ? round($sayi * 100 / count($ekipler)) : 0 ?>%"></i></div>
                    <strong><?= $sayi ?></strong>
                </div>
            <?php endforeach; ?>
        </aside>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
