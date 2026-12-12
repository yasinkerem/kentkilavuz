<?php
require_once 'includes/baslangic.php';

$oturum = yetki_kontrol(['admin', 'operator']);

$durumlar = ['Planlandı', 'Devam Ediyor', 'Tamamlandı'];
$birimler = satirlar_getir("SELECT DISTINCT sorumlu_birim FROM kategoriler ORDER BY sorumlu_birim");

$id = (int) ($_GET['id'] ?? 0);
$duzenleme = $id > 0;

if ($duzenleme) {
    $form = satir_getir("SELECT * FROM calismalar WHERE id = ?", [$id]);
    if (!$form) {
        mesaj_ekle('hata', 'Çalışma bulunamadı.');
        yonlendir('calismalar.php');
    }
    // İş kuralı: tamamlanmış çalışma düzenlenemez
    if ($form['durum'] == 'Tamamlandı') {
        mesaj_ekle('hata', 'Tamamlanmış çalışma düzenlenemez.');
        yonlendir('calismalar.php');
    }
} else {
    $form = [
        'mahalle_id' => '', 'baslik' => '', 'aciklama' => '', 'sorumlu_birim' => '',
        'baslangic' => date('Y-m-d'), 'bitis' => date('Y-m-d'), 'durum' => 'Planlandı',
    ];
}
$hatalar = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $form['mahalle_id'] = (int) ($_POST['mahalle_id'] ?? 0);
    $form['baslik'] = trim($_POST['baslik'] ?? '');
    $form['aciklama'] = trim($_POST['aciklama'] ?? '');
    $form['sorumlu_birim'] = $_POST['sorumlu_birim'] ?? '';
    $form['baslangic'] = $_POST['baslangic'] ?? '';
    $form['bitis'] = $_POST['bitis'] ?? '';
    $form['durum'] = $_POST['durum'] ?? '';

    if (!deger_getir("SELECT COUNT(*) FROM mahalleler WHERE id = ?", [$form['mahalle_id']])) {
        $hatalar[] = 'İlçe ve mahalle seçin.';
    }
    if (mb_strlen($form['baslik']) < 5) {
        $hatalar[] = 'Başlık en az 5 karakter olmalı.';
    }
    if (!deger_getir("SELECT COUNT(*) FROM kategoriler WHERE sorumlu_birim = ?", [$form['sorumlu_birim']])) {
        $hatalar[] = 'Sorumlu birimi seçin.';
    }
    if (!in_array($form['durum'], $durumlar)) {
        $hatalar[] = 'Durum seçin.';
    }

    // Tarihler YYYY-AA-GG biçiminde ve gerçek bir tarih olmalı
    $baslangic_gecerli = preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['baslangic']) && strtotime($form['baslangic']);
    $bitis_gecerli = preg_match('/^\d{4}-\d{2}-\d{2}$/', $form['bitis']) && strtotime($form['bitis']);
    if (!$baslangic_gecerli || !$bitis_gecerli) {
        $hatalar[] = 'Başlangıç ve bitiş tarihlerini girin.';
    } elseif ($form['bitis'] < $form['baslangic']) {
        // İş kuralı: bitiş tarihi başlangıçtan önce olamaz
        $hatalar[] = 'Bitiş tarihi başlangıç tarihinden önce olamaz.';
    }

    if (count($hatalar) == 0) {
        $degerler = [$form['mahalle_id'], $form['baslik'], $form['aciklama'], $form['sorumlu_birim'],
                     $form['baslangic'], $form['bitis'], $form['durum']];
        if ($duzenleme) {
            $degerler[] = $id;
            sorgu(
                "UPDATE calismalar SET mahalle_id = ?, baslik = ?, aciklama = ?, sorumlu_birim = ?,
                        baslangic = ?, bitis = ?, durum = ? WHERE id = ?",
                $degerler
            );
            mesaj_ekle('basari', 'Çalışma güncellendi.');
        } else {
            $degerler[] = $oturum['id'];
            sorgu(
                "INSERT INTO calismalar (mahalle_id, baslik, aciklama, sorumlu_birim, baslangic, bitis, durum, ekleyen_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                $degerler
            );
            mesaj_ekle('basari', 'Çalışma takvime eklendi.');
        }
        yonlendir('calismalar.php');
    }
}

$sayfa_basligi = $duzenleme ? 'Çalışmayı Düzenle' : 'Yeni Çalışma';
$aktif_sayfa = 'calismalar';
require 'includes/header.php';
?>

<section class="sayfa-ust">
    <div class="kapsayici">
        <h1><?= $sayfa_basligi ?></h1>
        <p>Çalışma, seçilen mahallenin "Mahallem" sayfasındaki takvimde görünür.</p>
    </div>
</section>

<div class="kapsayici sayfa-govde" style="max-width:760px">
    <?php hatalari_goster($hatalar); ?>

    <form class="kart" method="post" novalidate>
        <div class="form-ikili">
            <?php $secili_mahalle_id = $form['mahalle_id']; require 'includes/ilce_mahalle.php'; ?>
        </div>
        <div class="form-satir">
            <label for="baslik">Başlık</label>
            <input type="text" id="baslik" name="baslik" maxlength="120" value="<?= e($form['baslik']) ?>" placeholder="Örn: İçme suyu hattı yenileme">
        </div>
        <div class="form-satir">
            <label for="aciklama">Açıklama <small>(isteğe bağlı)</small></label>
            <textarea id="aciklama" name="aciklama" rows="3"><?= e($form['aciklama']) ?></textarea>
        </div>
        <div class="form-ikili">
            <div class="form-satir">
                <label for="sorumlu_birim">Sorumlu birim</label>
                <select id="sorumlu_birim" name="sorumlu_birim">
                    <option value="">Seçiniz</option>
                    <?php foreach ($birimler as $b): ?>
                        <option <?= secili($b['sorumlu_birim'], $form['sorumlu_birim']) ?>><?= e($b['sorumlu_birim']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-satir">
                <label for="durum">Durum</label>
                <select id="durum" name="durum">
                    <?php foreach ($durumlar as $d): ?>
                        <option <?= secili($d, $form['durum']) ?>><?= $d ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-ikili">
            <div class="form-satir">
                <label for="baslangic">Başlangıç tarihi</label>
                <input type="date" id="baslangic" name="baslangic" value="<?= e($form['baslangic']) ?>">
            </div>
            <div class="form-satir">
                <label for="bitis">Bitiş tarihi</label>
                <input type="date" id="bitis" name="bitis" value="<?= e($form['bitis']) ?>">
            </div>
        </div>
        <div class="islemler">
            <button type="submit" class="buton"><?= $duzenleme ? 'Değişiklikleri Kaydet' : 'Çalışmayı Ekle' ?></button>
            <a href="calismalar.php" class="buton buton-gri">Vazgeç</a>
        </div>
    </form>
</div>

<?php require 'includes/footer.php'; ?>
