<?php
require_once 'includes/baslangic.php';

$oturum = giris_zorunlu();
$personel_mi = in_array($oturum['rol'], ['admin', 'operator']);

$id = (int) ($_GET['id'] ?? 0);
$ihbar = satir_getir(
    "SELECT i.*, k.ad AS kategori, k.sorumlu_birim, k.renk, m.ad AS mahalle, m.ilce,
            u.ad_soyad AS bildiren, u.telefon AS bildiren_telefon, u.eposta AS bildiren_eposta
     FROM ihbarlar i
     JOIN kategoriler k ON k.id = i.kategori_id
     JOIN mahalleler m ON m.id = i.mahalle_id
     JOIN kullanicilar u ON u.id = i.kullanici_id
     WHERE i.id = ?",
    [$id]
);

if (!$ihbar || !ihbar_sayfasini_gorebilir_mi($ihbar, $oturum)) {
    http_response_code(404);
    $sayfa_basligi = 'İhbar bulunamadı';
    require 'includes/header.php';
    echo '<div class="kapsayici" style="max-width:560px;padding:64px 20px"><div class="kart bos-durum">'
        . '<h2>İhbar bulunamadı</h2><p>Aradığınız ihbar yok ya da görüntüleme yetkiniz bulunmuyor.</p>'
        . '<a href="panel.php" class="buton">Panele dön</a></div></div>';
    require 'includes/footer.php';
    exit;
}

$durumlar = ['Bekliyor', 'İptal'];
$hatalar = [];

// Operatör ve yönetici: ihbar onayı, çözüm onayı ve (bekleyen ihbar için) durum değişikliği.
// Ekip sevki sevk.php'den, çözüm kanıtı saha şefinin iş emirlerinden gelir.
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $personel_mi) {
    $islem = $_POST['islem'] ?? 'durum';
    $not = trim($_POST['not'] ?? '');

    if ($islem == 'onayla') {
        if ($ihbar['durum'] != 'Onay Bekliyor') {
            $hatalar[] = 'Bu ihbar onay beklemiyor.';
        } else {
            sorgu("UPDATE ihbarlar SET durum = 'Bekliyor', inceleme_notu = NULL, guncelleme_tarihi = NOW() WHERE id = ?", [$id]);
            mesaj_ekle('basari', $ihbar['takip_no'] . ' onaylandı, artık herkese açık listede görünüyor. Ekip sevk edebilirsiniz.');
            yonlendir('ihbar_detay.php?id=' . $id);
        }
    } elseif ($islem == 'reddet') {
        if ($ihbar['durum'] != 'Onay Bekliyor') {
            $hatalar[] = 'Bu ihbar onay beklemiyor.';
        } elseif (mb_strlen($not) < 5) {
            $hatalar[] = 'Reddetme nedenini en az 5 karakterle yazın.';
        } else {
            sorgu("UPDATE ihbarlar SET durum = 'İptal', inceleme_notu = ?, guncelleme_tarihi = NOW() WHERE id = ?", [$not, $id]);
            mesaj_ekle('basari', $ihbar['takip_no'] . ' reddedildi (iptal edildi).');
            yonlendir('ihbar_detay.php?id=' . $id);
        }
    } elseif ($islem == 'cozum_onayla') {
        if ($ihbar['durum'] != 'Çözüm Onayı Bekliyor') {
            $hatalar[] = 'Bu ihbarın çözümü onay beklemiyor.';
        } else {
            mysqli_begin_transaction($baglanti);
            try {
                sorgu("UPDATE ihbarlar SET durum = 'Çözüldü', cozum_tarihi = NOW(), inceleme_notu = NULL, guncelleme_tarihi = NOW() WHERE id = ?", [$id]);
                $puan = cozum_puani_ver($id);
                mysqli_commit($baglanti);
                mesaj_ekle('basari', 'Çözüm onaylandı, ihbar "Çözüldü" oldu. Vatandaşa ' . $puan . ' KentPuan verildi.');
                yonlendir('ihbar_detay.php?id=' . $id);
            } catch (mysqli_sql_exception $hata) {
                mysqli_rollback($baglanti);
                $hatalar[] = 'Çözüm onaylanamadı, işlem geri alındı.';
            }
        }
    } elseif ($islem == 'cozum_reddet') {
        if ($ihbar['durum'] != 'Çözüm Onayı Bekliyor') {
            $hatalar[] = 'Bu ihbarın çözümü onay beklemiyor.';
        } elseif (mb_strlen($not) < 5) {
            $hatalar[] = 'Çözümü neden kabul etmediğinizi en az 5 karakterle yazın.';
        } else {
            $son_sevk = satir_getir("SELECT id, ekip_id FROM sevkler WHERE ihbar_id = ? AND tamamlandi = 1 ORDER BY tamamlanma_tarihi DESC, id DESC LIMIT 1", [$id]);
            mysqli_begin_transaction($baglanti);
            try {
                if ($son_sevk) {
                    sorgu("UPDATE sevkler SET tamamlandi = 0, tamamlanma_tarihi = NULL WHERE id = ?", [$son_sevk['id']]);
                    sorgu("UPDATE ekipler SET durum = 'Görevde' WHERE id = ?", [$son_sevk['ekip_id']]);
                }
                sorgu("UPDATE ihbarlar SET durum = 'Çalışılıyor', inceleme_notu = ?, guncelleme_tarihi = NOW() WHERE id = ?", [$not, $id]);
                mysqli_commit($baglanti);
                mesaj_ekle('basari', 'Çözüm kabul edilmedi, iş saha şefine geri gönderildi.');
                yonlendir('ihbar_detay.php?id=' . $id);
            } catch (mysqli_sql_exception $hata) {
                mysqli_rollback($baglanti);
                $hatalar[] = 'İşlem yapılamadı, geri alındı.';
            }
        }
    } else {
        $yeni_durum = $_POST['durum'] ?? '';
        if (!in_array($yeni_durum, $durumlar)) {
            $hatalar[] = 'Geçerli bir durum seçin.';
        } elseif ($yeni_durum != $ihbar['durum'] && $ihbar['durum'] != 'Bekliyor' && !($ihbar['durum'] == 'İptal' && $yeni_durum == 'Bekliyor')) {
            $hatalar[] = 'Bu ihbarın durumu buradan değiştirilemez. Onay ve çözüm işlemleri için ilgili düğmeleri kullanın.';
        } elseif ($yeni_durum == $ihbar['durum'] && $not == '') {
            $hatalar[] = 'Durum zaten "' . $yeni_durum . '". Değiştirmek için farklı bir durum seçin ya da not yazın.';
        }

        if (count($hatalar) == 0) {
            sorgu(
                "UPDATE ihbarlar SET durum = ?, cozum_tarihi = NULL, guncelleme_tarihi = NOW() WHERE id = ?",
                [$yeni_durum, $id]
            );
            if ($not != '') {
                sorgu("INSERT INTO yorumlar (ihbar_id, kullanici_id, metin, durum) VALUES (?, ?, ?, 'Yayında')", [$id, $oturum['id'], $not]);
            }
            mesaj_ekle('basari', 'İhbar durumu "' . $yeni_durum . '" olarak güncellendi.');
            yonlendir('ihbar_detay.php?id=' . $id);
        }
    }
}

$sevkler = satirlar_getir(
    "SELECT s.*, e.ekip_kodu, e.ad AS ekip, e.plaka, u.ad_soyad AS atayan
     FROM sevkler s
     JOIN ekipler e ON e.id = s.ekip_id
     JOIN kullanicilar u ON u.id = s.atayan_id
     WHERE s.ihbar_id = ? ORDER BY s.atanma_tarihi DESC",
    [$id]
);

// Başka bir vatandaşın ihbarına bakılıyorsa sayfa herkese açık görünümde açılır
$baskasinin_ihbari = $oturum['rol'] == 'vatandas' && $oturum['id'] != $ihbar['kullanici_id'];

$destek_sayisi = deger_getir("SELECT COUNT(*) FROM destekler WHERE ihbar_id = ?", [$id]);

$adimlar = ['Onay Bekliyor', 'Bekliyor', 'Ekip Yolda', 'Çalışılıyor', 'Çözüldü'];
$adim_durumu = $ihbar['durum'] == 'Çözüm Onayı Bekliyor' ? 'Çalışılıyor' : $ihbar['durum'];
$simdiki_adim = array_search($adim_durumu, $adimlar);
$fotolar = ihbar_fotolari($id);

// Saha ekibinin yüklediği son çözüm fotoğrafı, ihbar fotoğrafının altında gösterilir
$cozum_foto = null;
foreach ($sevkler as $s) {
    if ($s['tamamlandi'] && $s['kanit_foto'] && !$cozum_foto) {
        $cozum_foto = $s['kanit_foto'];
    }
}

$sayfa_basligi = $ihbar['takip_no'];
$aktif_sayfa = $oturum['rol'] == 'vatandas' ? 'ihbarlarim' : 'ihbarlar';
if ($baskasinin_ihbari) {
    $aktif_sayfa = 'tum';
}
require 'includes/header.php';
?>

<section class="sayfa-ust">
    <div class="kapsayici sayfa-ust-ic">
        <div>
            <p style="margin-bottom:4px"><?= e($ihbar['takip_no']) ?> · <?= e($ihbar['kategori']) ?></p>
            <h1><?= e($ihbar['baslik']) ?></h1>
        </div>
        <?php if ($oturum['id'] == $ihbar['kullanici_id'] && in_array($ihbar['durum'], ['Onay Bekliyor', 'Bekliyor'])): ?>
            <div class="islemler">
                <a href="ihbar_duzenle.php?id=<?= $id ?>" class="buton buton-beyaz"><?= ikon('duzenle', 16) ?> Düzenle</a>
                <form action="ihbar_iptal.php" method="post" data-onay="Bu ihbarı iptal etmek istediğinize emin misiniz?">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <button type="submit" class="buton buton-tehlike"><?= ikon('sil', 16) ?> İptal Et</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="kapsayici sayfa-govde">
    <?php mesajlari_goster(); ?>
    <?php hatalari_goster($hatalar); ?>

    <div class="izgara duzen-sag">
        <div>
            <div class="kart bosluk-alt">
                <?php if (count($fotolar) > 0): ?>
                    <div class="foto-galeri <?= count($fotolar) == 1 ? 'tek' : '' ?>">
                        <?php foreach ($fotolar as $f): ?>
                            <a href="<?= e($f['yol']) ?>" target="_blank"><img src="<?= e($f['yol']) ?>" alt="İhbar fotoğrafı"></a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="foto-yok"><span><?= ikon('kamera', 22) ?> Bildiren kişi fotoğraf eklememiş</span></div>
                <?php endif; ?>

                <?php if ($cozum_foto): ?>
                    <h3>Çözüm fotoğrafı</h3>
                    <a href="<?= e($cozum_foto) ?>" target="_blank"><img src="<?= e($cozum_foto) ?>" alt="Çözüm fotoğrafı" class="detay-foto"></a>
                <?php endif; ?>

                <div class="ihbar-ozet-ust">
                    <div><?= durum_etiketi($ihbar['durum']) ?> <?= oncelik_etiketi($ihbar['oncelik']) ?></div>
                    <span class="kucuk-bilgi"><span><?= ikon('kisiler', 14) ?> <?= $destek_sayisi ?> kişi destekledi</span></span>
                </div>

                <?php if ($ihbar['durum'] == 'Onay Bekliyor'): ?>
                    <div class="uyari uyari-bilgi" style="margin:20px 0 0">Bu ihbar operatör onayını bekliyor. Onaylanınca herkese açık listede görünür.</div>
                <?php elseif ($ihbar['durum'] == 'Çözüm Onayı Bekliyor'): ?>
                    <div class="uyari uyari-bilgi" style="margin:20px 0 0">Saha ekibi çözümü bildirdi, operatör incelemesi bekleniyor.</div>
                <?php endif; ?>
                <?php $not_gorebilir = ($ihbar['durum'] == 'Çalışılıyor' && $oturum['rol'] != 'vatandas') || ($ihbar['durum'] == 'İptal' && ($personel_mi || $oturum['id'] == $ihbar['kullanici_id'])); ?>
                <?php if ($ihbar['inceleme_notu'] && $not_gorebilir): ?>
                    <div class="uyari uyari-hata" style="margin:20px 0 0"><strong>Operatör notu:</strong> <?= e($ihbar['inceleme_notu']) ?></div>
                <?php endif; ?>
                <?php if ($ihbar['durum'] == 'İptal'): ?>
                    <div class="uyari uyari-bilgi" style="margin:20px 0 0">Bu ihbar iptal edilmiştir.</div>
                <?php else: ?>
                    <div class="takip-adimlari">
                        <?php foreach ($adimlar as $sira => $adim):
                            $sinif = '';
                            if ($sira < $simdiki_adim || $ihbar['durum'] == 'Çözüldü') $sinif = 'tamam';
                            elseif ($sira == $simdiki_adim) $sinif = 'simdi';
                        ?>
                            <div class="takip-adim <?= $sinif ?>">
                                <span><?= $sinif == 'tamam' ? '✓' : $sira + 1 ?></span>
                                <?= $adim ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <h3 style="margin-top:24px">Açıklama</h3>
                <p style="margin-top:0"><?= nl2br(e($ihbar['aciklama'])) ?></p>
            </div>

            <?php require 'includes/yorumlar.php'; ?>
        </div>

        <aside>
            <?php if ($oturum['rol'] == 'vatandas' && !in_array($ihbar['durum'], ['İptal', 'Onay Bekliyor'])): ?>
                <?php require 'includes/destek_kutusu.php'; ?>
            <?php endif; ?>

            <?php if ($personel_mi && $ihbar['durum'] == 'Onay Bekliyor'): ?>
                <?php // 150 m içinde aynı türde onaylı, açık bir ihbar varsa operatör onaylamadan önce uyarılır
                $benzer = yakindaki_acik_ihbar($ihbar['kategori_id'], $ihbar['enlem'], $ihbar['boylam'], $ihbar['id']); ?>
                <form class="kart onay-kutu bosluk-alt" method="post">
                    <h3>İhbar onayı</h3>
                    <?php if ($benzer): ?>
                        <div class="uyari uyari-bilgi">
                            <strong>Benzer ihbar var.</strong>
                            150 m yakında aynı türde açık bir ihbar bulunuyor:
                            <a href="ihbar_detay.php?id=<?= $benzer['id'] ?>"><?= e($benzer['takip_no']) ?> - <?= e($benzer['baslik']) ?></a>.
                            Aynı sorunsa bu ihbarı ret nedeni yazarak reddedebilirsiniz.
                        </div>
                    <?php endif; ?>
                    <small style="display:block;margin-bottom:10px;color:var(--yazi-soluk)">Onaylanan ihbar herkese açık listede görünür ve ekip sevk edilebilir. Reddedilen ihbar iptal edilir.</small>
                    <div class="form-satir">
                        <label for="not-onay">Ret nedeni <small>(yalnızca reddederken zorunlu)</small></label>
                        <textarea id="not-onay" name="not" rows="2" style="min-height:60px"></textarea>
                    </div>
                    <div class="islemler">
                        <button type="submit" name="islem" value="onayla" class="buton"<?= $benzer ? ' data-onay="Yakında benzer bir ihbar var. Yine de onaylansın mı?"' : '' ?>>Onayla</button>
                        <button type="submit" name="islem" value="reddet" class="buton buton-tehlike" data-onay="Bu ihbar reddedilip iptal edilsin mi?">Reddet</button>
                    </div>
                </form>
            <?php endif; ?>
            <?php if ($personel_mi && $ihbar['durum'] == 'Çözüm Onayı Bekliyor'): ?>
                <form class="kart onay-kutu bosluk-alt" method="post">
                    <h3>Çözüm onayı</h3>
                    <small style="display:block;margin-bottom:10px;color:var(--yazi-soluk)">Saha ekibinin çözüm notunu ve kanıt fotoğrafını aşağıdaki "Saha ekibi" bölümünde inceleyin. Onaylarsanız ihbar "Çözüldü" olur ve vatandaşa KentPuan verilir.</small>
                    <div class="form-satir">
                        <label for="not-cozum">Not <small>(yalnızca geri gönderirken zorunlu)</small></label>
                        <textarea id="not-cozum" name="not" rows="2" style="min-height:60px"></textarea>
                    </div>
                    <div class="islemler">
                        <button type="submit" name="islem" value="cozum_onayla" class="buton">Çözümü Onayla</button>
                        <button type="submit" name="islem" value="cozum_reddet" class="buton buton-tehlike" data-onay="Çözüm kabul edilmeyip iş sahaya geri gönderilsin mi?">Geri Gönder</button>
                    </div>
                </form>
            <?php endif; ?>
            <?php if ($personel_mi && $ihbar['durum'] == 'Bekliyor'): ?>
                <a href="sevk.php#ihbar-<?= $id ?>" class="buton buton-vurgu buton-tam bosluk-alt"><?= ikon('kamyon', 18) ?> Ekip Sevk Et</a>
            <?php endif; ?>
            <?php if ($personel_mi && $ihbar['oncelik'] == 'Acil' && in_array($ihbar['durum'], ['Bekliyor', 'Ekip Yolda', 'Çalışılıyor', 'Çözüm Onayı Bekliyor'])): ?>
                <a href="acil_durum.php?ihbar_id=<?= $id ?>" class="buton buton-tehlike buton-tam bosluk-alt"><?= ikon('uyari', 18) ?> Acil Uyarı Başlat</a>
            <?php endif; ?>
            <?php if (ihbari_gorebilir_mi($ihbar, $oturum)): ?>
                <a href="tutanak.php?id=<?= $id ?>" class="buton buton-gri buton-tam bosluk-alt"><?= ikon('liste', 18) ?> Tutanak (yazdır)</a>
            <?php endif; ?>
            <?php if ($personel_mi && in_array($ihbar['durum'], ['Bekliyor', 'İptal'])): ?>
                <form class="kart bosluk-alt" method="post">
                    <h3>Durumu güncelle</h3>
                    <small style="display:block;margin-bottom:10px;color:var(--yazi-soluk)">Bekleyen ihbar iptal edilebilir. Ekip sevki ve çözüm onayı ilgili bölümlerden yapılır.</small>
                    <div class="form-satir">
                        <label for="durum">Yeni durum</label>
                        <select id="durum" name="durum">
                            <?php foreach ($durumlar as $d): ?>
                                <option <?= secili($d, $ihbar['durum']) ?>><?= $d ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-satir">
                        <label for="not">Vatandaşa not <small>(isteğe bağlı)</small></label>
                        <textarea id="not" name="not" rows="3" style="min-height:80px"></textarea>
                    </div>
                    <button type="submit" class="buton buton-tam">Kaydet</button>
                </form>
            <?php endif; ?>

            <div class="kart bosluk-alt">
                <h3>İhbar bilgileri</h3>
                <dl class="bilgi-listesi" style="grid-template-columns:1fr">
                    <?php if ($baskasinin_ihbari): ?>
                        <dt>Bildiren</dt><dd><?= e(maskele($ihbar['bildiren'])) ?></dd>
                    <?php endif; ?>
                    <dt>Sorumlu birim</dt><dd><?= e($ihbar['sorumlu_birim']) ?></dd>
                    <dt>Konum</dt>
                    <dd><?= e($ihbar['mahalle']) ?> Mah., <?= e($ihbar['ilce']) ?><br><small style="font-weight:400"><?= e($ihbar['adres']) ?></small></dd>
                    <dt>Koordinat</dt><dd><?= $ihbar['enlem'] ?>, <?= $ihbar['boylam'] ?></dd>
                    <dt>Bildirim tarihi</dt><dd><?= tarih_tr($ihbar['olusturma_tarihi']) ?></dd>
                    <?php if ($ihbar['guncelleme_tarihi']): ?>
                        <dt>Son güncelleme</dt><dd><?= tarih_tr($ihbar['guncelleme_tarihi']) ?></dd>
                    <?php endif; ?>
                    <?php if ($ihbar['cozum_tarihi']): ?>
                        <dt>Çözüm tarihi</dt><dd><?= tarih_tr($ihbar['cozum_tarihi']) ?></dd>
                    <?php endif; ?>
                </dl>
            </div>

            <?php if ($oturum['rol'] != 'vatandas'): ?>
                <div class="kart bosluk-alt">
                    <h3>Bildiren</h3>
                    <p style="margin:0"><strong><?= e($ihbar['bildiren']) ?></strong></p>
                    <div class="kucuk-bilgi" style="flex-direction:column;gap:2px;margin-top:6px">
                        <span><?= ikon('telefon', 14) ?> <?= e($ihbar['bildiren_telefon'] ?: '-') ?></span>
                        <span><?= ikon('posta', 14) ?> <?= e($ihbar['bildiren_eposta']) ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <div class="kart">
                <h3>Saha ekibi</h3>
                <?php if (count($sevkler) == 0): ?>
                    <p style="color:var(--yazi-soluk);margin:0">Henüz ekip yönlendirilmedi.</p>
                <?php endif; ?>
                <?php foreach ($sevkler as $s): ?>
                    <div class="yorum">
                        <div>
                            <strong><?= e($s['ekip_kodu']) ?></strong> - <?= e($s['ekip']) ?>
                            <div class="yorum-ust"><?= e($s['plaka']) ?> · <?= tarih_tr($s['atanma_tarihi']) ?></div>
                            <?php if ($s['sevk_notu']): ?><p><?= e($s['sevk_notu']) ?></p><?php endif; ?>
                            <?php if ($s['tamamlandi']): ?>
                                <p style="color:#166534"><?= ikon('onay', 14) ?> <?= e($s['cozum_notu']) ?></p>
                                <?php if ($s['kanit_foto']): ?>
                                    <a href="<?= e($s['kanit_foto']) ?>" target="_blank"><img src="<?= e($s['kanit_foto']) ?>" alt="Kanıt fotoğrafı" class="kanit-foto"></a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </aside>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
