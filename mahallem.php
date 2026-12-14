<?php
require_once 'includes/baslangic.php';

$oturum = giris_zorunlu();

// Varsayılan olarak kullanıcının kendi mahallesi, istenirse başka mahalle seçilebilir
$mahalle_id = (int) ($_GET['mahalle_id'] ?? 0);
if ($mahalle_id == 0) {
    $mahalle_id = (int) deger_getir("SELECT mahalle_id FROM kullanicilar WHERE id = ?", [$oturum['id']]);
}
$mahalle = satir_getir("SELECT * FROM mahalleler WHERE id = ?", [$mahalle_id]);

// Takvimde gösterilecek ay: ?ay=2026-11 (yoksa bu ay)
$ay = $_GET['ay'] ?? date('Y-m');
if (!preg_match('/^\d{4}-\d{2}$/', $ay) || !strtotime($ay . '-01')) {
    $ay = date('Y-m');
}
$ilk_gun = strtotime($ay . '-01');
$gun_sayisi = (int) date('t', $ilk_gun);
$bos_gun = (int) date('N', $ilk_gun) - 1;
$onceki_ay = date('Y-m', strtotime('-1 month', $ilk_gun));
$sonraki_ay = date('Y-m', strtotime('+1 month', $ilk_gun));
$aylar = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];

if ($mahalle) {
    $istatistik = satir_getir(
        "SELECT SUM(durum IN ('Bekliyor', 'Ekip Yolda', 'Çalışılıyor', 'Çözüm Onayı Bekliyor')) AS acik,
                SUM(durum = 'Çözüldü') AS cozulen,
                (SELECT COUNT(*) FROM destekler d JOIN ihbarlar i2 ON i2.id = d.ihbar_id WHERE i2.mahalle_id = ?) AS destek
         FROM ihbarlar WHERE mahalle_id = ?",
        [$mahalle_id, $mahalle_id]
    );

    $acik_ihbarlar = satirlar_getir(
        "SELECT i.id, i.takip_no, i.baslik, i.durum, i.oncelik, i.olusturma_tarihi, k.ad AS kategori, k.renk
         FROM ihbarlar i JOIN kategoriler k ON k.id = i.kategori_id
         WHERE i.mahalle_id = ? AND i.durum IN ('Bekliyor', 'Ekip Yolda', 'Çalışılıyor', 'Çözüm Onayı Bekliyor')
         ORDER BY i.olusturma_tarihi DESC",
        [$mahalle_id]
    );

    $en_cok_desteklenen = satirlar_getir(
        "SELECT i.id, i.takip_no, i.baslik, i.durum, COUNT(d.id) AS destek
         FROM ihbarlar i JOIN destekler d ON d.ihbar_id = i.id
         WHERE i.mahalle_id = ? AND i.durum NOT IN ('İptal', 'Onay Bekliyor')
         GROUP BY i.id ORDER BY destek DESC LIMIT 3",
        [$mahalle_id]
    );

    // Bu ayla kesişen çalışmalar takvim için
    $ay_sonu = date('Y-m-t', $ilk_gun);
    $ay_calismalari = satirlar_getir(
        "SELECT * FROM calismalar WHERE mahalle_id = ? AND baslangic <= ? AND bitis >= ? ORDER BY baslangic",
        [$mahalle_id, $ay_sonu, $ay . '-01']
    );

    $yaklasan = satirlar_getir(
        "SELECT * FROM calismalar WHERE mahalle_id = ? AND durum <> 'Tamamlandı' ORDER BY baslangic LIMIT 5",
        [$mahalle_id]
    );
}

$sayfa_basligi = 'Mahallem';
$aktif_sayfa = 'mahallem';
require 'includes/header.php';
?>

<section class="sayfa-ust">
    <div class="kapsayici sayfa-ust-ic">
        <div>
            <h1><?= $mahalle ? e($mahalle['ad']) . ' Mahallesi' : 'Mahallem' ?></h1>
            <p><?= $mahalle ? e($mahalle['ilce']) . ' · Nüfus ' . number_format($mahalle['nufus'], 0, ',', '.') : 'Mahalle seçin' ?></p>
        </div>
        <form method="get" class="mahalle-sec">
            <?php $secili_mahalle_id = $mahalle_id; require 'includes/ilce_mahalle.php'; ?>
            <button type="submit" class="buton buton-beyaz">Göster</button>
        </form>
    </div>
</section>

<div class="kapsayici sayfa-govde">
    <?php if (!$mahalle): ?>
        <div class="kart bos-durum">Mahallenizi görmek için yukarıdan ilçe ve mahalle seçin.</div>
    <?php else: ?>

    <div class="izgara izgara-4 bosluk-alt">
        <div class="kart istatistik istatistik-kart" style="--renk:#d97706">
            <div class="istatistik-ikon"><?= ikon('saat', 22) ?></div>
            <div><strong><?= (int) $istatistik['acik'] ?></strong><span>Açık ihbar</span></div>
        </div>
        <div class="kart istatistik istatistik-kart" style="--renk:#16a34a">
            <div class="istatistik-ikon"><?= ikon('onay', 22) ?></div>
            <div><strong><?= (int) $istatistik['cozulen'] ?></strong><span>Çözülen ihbar</span></div>
        </div>
        <div class="kart istatistik istatistik-kart" style="--renk:#0f5ea8">
            <div class="istatistik-ikon"><?= ikon('bina', 22) ?></div>
            <div><strong><?= count($ay_calismalari) ?></strong><span>Bu ay çalışma</span></div>
        </div>
        <div class="kart istatistik istatistik-kart" style="--renk:#7c3aed">
            <div class="istatistik-ikon"><?= ikon('kisiler', 22) ?></div>
            <div><strong><?= (int) $istatistik['destek'] ?></strong><span>Toplam destek</span></div>
        </div>
    </div>

    <div class="izgara duzen-sag">
        <div class="kart">
            <div class="kart-baslik">
                <h3>Çalışma takvimi: <?= $aylar[(int) date('n', $ilk_gun)] ?> <?= date('Y', $ilk_gun) ?></h3>
                <div class="islemler">
                    <a href="?mahalle_id=<?= $mahalle_id ?>&ay=<?= $onceki_ay ?>" class="buton buton-gri buton-kucuk">&larr; Önceki</a>
                    <a href="?mahalle_id=<?= $mahalle_id ?>&ay=<?= $sonraki_ay ?>" class="buton buton-gri buton-kucuk">Sonraki &rarr;</a>
                </div>
            </div>

            <div class="takvim">
                <?php foreach (['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'] as $g): ?>
                    <div class="takvim-gun-adi"><?= $g ?></div>
                <?php endforeach; ?>

                <?php for ($i = 0; $i < $bos_gun; $i++): ?>
                    <div class="takvim-gun bos"></div>
                <?php endfor; ?>

                <?php for ($gun = 1; $gun <= $gun_sayisi; $gun++):
                    $tarih = $ay . '-' . str_pad($gun, 2, '0', STR_PAD_LEFT);
                ?>
                    <div class="takvim-gun <?= $tarih == date('Y-m-d') ? 'bugun' : '' ?>">
                        <span><?= $gun ?></span>
                        <?php foreach ($ay_calismalari as $c): ?>
                            <?php if ($c['baslangic'] <= $tarih && $c['bitis'] >= $tarih): ?>
                                <i class="takvim-is takvim-<?= $c['durum'] == 'Tamamlandı' ? 'bitti' : 'plan' ?>" title="<?= e($c['baslik']) ?>"><?= e($c['baslik']) ?></i>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endfor; ?>
            </div>
        </div>

        <aside>
            <div class="kart bosluk-alt">
                <h3>Planlı çalışmalar</h3>
                <?php if (count($yaklasan) == 0): ?>
                    <p style="color:var(--yazi-soluk);margin:0">Planlanmış çalışma yok.</p>
                <?php endif; ?>
                <?php foreach ($yaklasan as $c): ?>
                    <div class="yorum">
                        <div>
                            <strong><?= e($c['baslik']) ?></strong> <?= calisma_etiketi($c['durum']) ?>
                            <div class="yorum-ust"><?= e($c['sorumlu_birim']) ?> · <?= tarih_tr($c['baslangic'], false) ?><?= $c['bitis'] != $c['baslangic'] ? ' - ' . tarih_tr($c['bitis'], false) : '' ?></div>
                            <?php if ($c['aciklama']): ?><p><?= e($c['aciklama']) ?></p><?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="kart">
                <h3>En çok destek alanlar</h3>
                <?php if (count($en_cok_desteklenen) == 0): ?>
                    <p style="color:var(--yazi-soluk);margin:0">Henüz destek verilmiş ihbar yok.</p>
                <?php endif; ?>
                <?php foreach ($en_cok_desteklenen as $i): ?>
                    <div class="yorum">
                        <span class="avatar"><?= $i['destek'] ?></span>
                        <div>
                            <a href="ihbar_detay.php?id=<?= $i['id'] ?>"><strong><?= e($i['baslik']) ?></strong></a>
                            <div class="yorum-ust"><?= e($i['takip_no']) ?> · <?= durum_etiketi($i['durum']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </aside>
    </div>

    <div class="kart" style="margin-top:24px">
        <h3>Mahalledeki açık ihbarlar (<?= count($acik_ihbarlar) ?>)</h3>
        <?php if (count($acik_ihbarlar) == 0): ?>
            <p style="color:var(--yazi-soluk);margin:0">Mahallede açık ihbar yok.</p>
        <?php else: ?>
            <div class="tablo-kutu">
                <table class="tablo">
                    <tr><th>İhbar</th><th>Öncelik</th><th>Durum</th><th>Tarih</th></tr>
                    <?php foreach ($acik_ihbarlar as $i): ?>
                        <tr>
                            <td>
                                <a href="ihbar_detay.php?id=<?= $i['id'] ?>"><strong><?= e($i['baslik']) ?></strong></a>
                                <small><?= e($i['takip_no']) ?> · <?= e($i['kategori']) ?></small>
                            </td>
                            <td><?= oncelik_etiketi($i['oncelik']) ?></td>
                            <td><?= durum_etiketi($i['durum']) ?></td>
                            <td><?= ne_zaman($i['olusturma_tarihi']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <?php endif; ?>
</div>

<?php require 'includes/footer.php'; ?>
