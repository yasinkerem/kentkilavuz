<?php
require_once 'includes/baslangic.php';

$oturum = yetki_kontrol(['saha']);
$hatalar = [];
$hatali_sevk = 0;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sevk_id = (int) ($_POST['sevk_id'] ?? 0);
    $islem = $_POST['islem'] ?? '';

    // Sadece şefi olduğu ekibin açık işi üzerinde işlem yapılabilir
    $is = satir_getir(
        "SELECT s.*, i.durum, i.takip_no, i.kullanici_id
         FROM sevkler s
         JOIN ekipler e ON e.id = s.ekip_id
         JOIN ihbarlar i ON i.id = s.ihbar_id
         WHERE s.id = ? AND e.sef_id = ? AND s.tamamlandi = 0",
        [$sevk_id, $oturum['id']]
    );

    if (!$is) {
        mesaj_ekle('hata', 'İş emri bulunamadı.');
        yonlendir('is_emirlerim.php');
    }

    if ($islem == 'basla') {
        if ($is['durum'] != 'Ekip Yolda') {
            mesaj_ekle('hata', 'Bu iş zaten başlatılmış.');
        } else {
            sorgu("UPDATE ihbarlar SET durum = 'Çalışılıyor', guncelleme_tarihi = NOW() WHERE id = ?", [$is['ihbar_id']]);
            mesaj_ekle('basari', $is['takip_no'] . ' için çalışma başladı.');
        }
        yonlendir('is_emirlerim.php');
    }

    if ($islem == 'kapat') {
        $cozum_notu = trim($_POST['cozum_notu'] ?? '');

        // İş kuralı 4: kanıt fotoğrafı ve en az 8 karakterlik çözüm notu zorunlu
        if ($is['durum'] != 'Çalışılıyor') {
            $hatalar[] = 'Önce "Çalışmaya Başla" ile işi başlatın.';
        }
        if (mb_strlen($cozum_notu) < 8) {
            $hatalar[] = 'Çözüm notu en az 8 karakter olmalı.';
        }
        if (empty($_FILES['kanit_foto']['name'])) {
            $hatalar[] = 'Kanıt fotoğrafı yüklemeden iş kapatılamaz.';
        }

        $kanit = false;
        if (count($hatalar) == 0) {
            $foto_hatasi = '';
            $kanit = foto_yukle($_FILES['kanit_foto'], $foto_hatasi);
            if ($kanit === false) {
                $hatalar[] = $foto_hatasi;
            }
        }

        if (count($hatalar) == 0) {
            // Sevk, ihbar ve ekip birlikte güncellenir. İhbar operatör onayına gider, puan onayda verilir.
            mysqli_begin_transaction($baglanti);
            try {
                sorgu(
                    "UPDATE sevkler SET cozum_notu = ?, kanit_foto = ?, tamamlanma_tarihi = NOW(), tamamlandi = 1 WHERE id = ?",
                    [$cozum_notu, $kanit, $sevk_id]
                );
                sorgu("UPDATE ihbarlar SET durum = 'Çözüm Onayı Bekliyor', inceleme_notu = NULL, guncelleme_tarihi = NOW() WHERE id = ?", [$is['ihbar_id']]);
                sorgu("UPDATE ekipler SET durum = 'Müsait' WHERE id = ?", [$is['ekip_id']]);
                mysqli_commit($baglanti);
                mesaj_ekle('basari', $is['takip_no'] . ' için çözüm bildirildi, operatör onayı bekleniyor. Ekip yeniden müsait.');
                yonlendir('is_emirlerim.php');
            } catch (mysqli_sql_exception $hata) {
                mysqli_rollback($baglanti);
                foto_sil($kanit);
                $hatalar[] = 'İş kapatılamadı, işlem geri alındı.';
            }
        }
        $hatali_sevk = $sevk_id;
    }
}

$isler = satirlar_getir(
    "SELECT s.id AS sevk_id, s.atanma_tarihi, s.sevk_notu, i.id, i.takip_no, i.baslik, i.aciklama, i.adres,
            i.durum, i.oncelik, i.foto, i.inceleme_notu, e.ekip_kodu, m.ad AS mahalle, m.ilce, k.ad AS kategori
     FROM sevkler s
     JOIN ekipler e ON e.id = s.ekip_id
     JOIN ihbarlar i ON i.id = s.ihbar_id
     JOIN mahalleler m ON m.id = i.mahalle_id
     JOIN kategoriler k ON k.id = i.kategori_id
     WHERE e.sef_id = ? AND s.tamamlandi = 0
     ORDER BY FIELD(i.oncelik, 'Acil', 'Yüksek', 'Normal', 'Düşük'), s.atanma_tarihi",
    [$oturum['id']]
);

$bitenler = satirlar_getir(
    "SELECT s.tamamlanma_tarihi, s.cozum_notu, i.id, i.takip_no, i.baslik, i.durum, e.ekip_kodu
     FROM sevkler s
     JOIN ekipler e ON e.id = s.ekip_id
     JOIN ihbarlar i ON i.id = s.ihbar_id
     WHERE e.sef_id = ? AND s.tamamlandi = 1
     ORDER BY s.tamamlanma_tarihi DESC LIMIT 5",
    [$oturum['id']]
);

$sayfa_basligi = 'İş Emirlerim';
$aktif_sayfa = 'isler';
require 'includes/header.php';
?>

<section class="sayfa-ust">
    <div class="kapsayici">
        <h1>İş Emirlerim</h1>
        <p>Ekibinize atanan işler. Çözümü bildirmek için kanıt fotoğrafı ve çözüm notu gerekir; operatör onaylayınca ihbar kapanır.</p>
    </div>
</section>

<div class="kapsayici sayfa-govde">
    <?php mesajlari_goster(); ?>
    <?php hatalari_goster($hatalar); ?>

    <?php if (count($isler) == 0): ?>
        <div class="kart bos-durum bosluk-alt">Ekiplerinize atanmış açık iş yok.</div>
    <?php endif; ?>

    <?php foreach ($isler as $is): ?>
        <div class="kart is-karti bosluk-alt" id="is-<?= $is['sevk_id'] ?>">
            <div class="kart-baslik">
                <div>
                    <small><?= e($is['takip_no']) ?> · <?= e($is['kategori']) ?> · <?= e($is['ekip_kodu']) ?></small>
                    <h3><a href="ihbar_detay.php?id=<?= $is['id'] ?>"><?= e($is['baslik']) ?></a></h3>
                </div>
                <div><?= oncelik_etiketi($is['oncelik']) ?> <?= durum_etiketi($is['durum']) ?></div>
            </div>

            <div class="izgara izgara-2">
                <div>
                    <p style="margin-top:0"><?= nl2br(e($is['aciklama'])) ?></p>
                    <div class="kucuk-bilgi">
                        <span><?= ikon('konum', 14) ?> <?= e($is['mahalle']) ?>, <?= e($is['ilce']) ?> · <?= e($is['adres'] != '' ? $is['adres'] : '-') ?></span>
                        <span><?= ikon('saat', 14) ?> <?= ne_zaman($is['atanma_tarihi']) ?> atandı</span>
                    </div>
                    <?php if ($is['inceleme_notu']): ?>
                        <div class="uyari uyari-hata"><strong>Çözüm geri gönderildi:</strong> <?= e($is['inceleme_notu']) ?></div>
                    <?php endif; ?>
                    <?php if ($is['sevk_notu']): ?>
                        <p><strong>Operatör notu:</strong> <?= e($is['sevk_notu']) ?></p>
                    <?php endif; ?>
                    <?php if ($is['foto']): ?>
                        <img src="<?= e($is['foto']) ?>" alt="İhbar fotoğrafı" class="is-foto">
                    <?php endif; ?>
                </div>

                <div>
                    <?php if ($is['durum'] == 'Ekip Yolda'): ?>
                        <form method="post">
                            <input type="hidden" name="sevk_id" value="<?= $is['sevk_id'] ?>">
                            <input type="hidden" name="islem" value="basla">
                            <button type="submit" class="buton buton-tam buton-buyuk"><?= ikon('kamyon', 18) ?> Çalışmaya Başla</button>
                        </form>
                        <small>Olay yerine vardığınızda başlatın. Kapatma formu çalışma başlayınca açılır.</small>
                    <?php else: ?>
                        <form method="post" enctype="multipart/form-data" novalidate>
                            <input type="hidden" name="sevk_id" value="<?= $is['sevk_id'] ?>">
                            <input type="hidden" name="islem" value="kapat">
                            <div class="form-satir">
                                <label for="cozum_notu_<?= $is['sevk_id'] ?>">Çözüm notu</label>
                                <textarea id="cozum_notu_<?= $is['sevk_id'] ?>" name="cozum_notu" rows="3" data-sayac="8"><?= $hatali_sevk == $is['sevk_id'] ? e($_POST['cozum_notu'] ?? '') : '' ?></textarea>
                            </div>
                            <div class="form-satir">
                                <label for="kanit_<?= $is['sevk_id'] ?>">Kanıt fotoğrafı <small>(JPG/PNG/WEBP, en fazla 2 MB)</small></label>
                                <input type="file" id="kanit_<?= $is['sevk_id'] ?>" name="kanit_foto" accept="image/jpeg,image/png,image/webp">
                            </div>
                            <button type="submit" class="buton buton-tam"><?= ikon('onay', 18) ?> Çözüldü Olarak Kapat</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <div class="kart">
        <h3>Son tamamlanan işler</h3>
        <?php if (count($bitenler) == 0): ?>
            <p style="color:var(--yazi-soluk);margin:0">Henüz tamamlanan iş yok.</p>
        <?php endif; ?>
        <?php foreach ($bitenler as $b): ?>
            <div class="yorum">
                <span class="avatar"><?= ikon('onay', 16) ?></span>
                <div>
                    <a href="ihbar_detay.php?id=<?= $b['id'] ?>"><strong><?= e($b['baslik']) ?></strong></a>
                    <div class="yorum-ust"><?= e($b['takip_no']) ?> · <?= e($b['ekip_kodu']) ?> · <?= tarih_tr($b['tamamlanma_tarihi']) ?></div>
                    <p><?= e($b['cozum_notu']) ?> <?= durum_etiketi($b['durum']) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
