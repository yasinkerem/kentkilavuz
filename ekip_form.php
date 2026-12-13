<?php
require_once 'includes/baslangic.php';

$oturum = yetki_kontrol(['admin', 'operator']);

$kategoriler = satirlar_getir("SELECT id, ad FROM kategoriler WHERE aktif = 1 ORDER BY ad");
$sefler = satirlar_getir("SELECT id, ad_soyad FROM kullanicilar WHERE rol = 'saha' AND aktif = 1 ORDER BY ad_soyad");
$durumlar = ['Müsait', 'Görevde', 'Bakımda'];

$id = (int) ($_GET['id'] ?? 0);
$duzenleme = $id > 0;
$acik_is = 0;

if ($duzenleme) {
    $form = satir_getir("SELECT * FROM ekipler WHERE id = ?", [$id]);
    if (!$form) {
        mesaj_ekle('hata', 'Ekip bulunamadı.');
        yonlendir('ekipler.php');
    }
    $acik_is = deger_getir("SELECT COUNT(*) FROM sevkler WHERE ekip_id = ? AND tamamlandi = 0", [$id]);
} else {
    $form = ['ekip_kodu' => '', 'ad' => '', 'plaka' => '', 'kategori_id' => '', 'sef_id' => '', 'telefon' => '', 'durum' => 'Müsait'];
}
$hatalar = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $form['ekip_kodu'] = strtoupper(trim($_POST['ekip_kodu'] ?? ''));
    $form['ad'] = trim($_POST['ad'] ?? '');
    $form['plaka'] = strtoupper(trim($_POST['plaka'] ?? ''));
    $form['kategori_id'] = (int) ($_POST['kategori_id'] ?? 0);
    $form['sef_id'] = $_POST['sef_id'] ?? '';
    $form['telefon'] = preg_replace('/\D/', '', $_POST['telefon'] ?? '');
    $form['durum'] = $_POST['durum'] ?? '';

    if (mb_strlen($form['ekip_kodu']) < 3) {
        $hatalar[] = 'Ekip kodunu yazın (örn: FEN-02).';
    } elseif (deger_getir("SELECT COUNT(*) FROM ekipler WHERE ekip_kodu = ? AND id <> ?", [$form['ekip_kodu'], $id])) {
        $hatalar[] = 'Bu ekip kodu başka bir ekipte kullanılıyor.';
    }
    if (mb_strlen($form['ad']) < 3) {
        $hatalar[] = 'Ekip adını yazın.';
    }
    if (mb_strlen($form['plaka']) < 5) {
        $hatalar[] = 'Araç plakasını yazın (örn: 45 FEN 201).';
    } elseif (deger_getir("SELECT COUNT(*) FROM ekipler WHERE plaka = ? AND id <> ?", [$form['plaka'], $id])) {
        $hatalar[] = 'Bu plaka başka bir ekipte kayıtlı.';
    }
    if (!deger_getir("SELECT COUNT(*) FROM kategoriler WHERE id = ?", [$form['kategori_id']])) {
        $hatalar[] = 'Ekibin uzmanlık alanını seçin.';
    }
    if ($form['sef_id'] != '' && !deger_getir("SELECT COUNT(*) FROM kullanicilar WHERE id = ? AND rol = 'saha' AND aktif = 1", [$form['sef_id']])) {
        $hatalar[] = 'Şef olarak yalnızca saha şefi seçilebilir.';
    }
    if ($form['telefon'] != '' && !preg_match('/^05\d{9}$/', $form['telefon'])) {
        $hatalar[] = 'Telefon 05XX XXX XX XX biçiminde olmalı.';
    }
    if (!in_array($form['durum'], $durumlar)) {
        $hatalar[] = 'Durum seçin.';
    } elseif ($acik_is > 0 && $form['durum'] != 'Görevde') {
        // Açık işi olan ekip iş bitmeden müsait ya da bakımda yapılamaz
        $hatalar[] = 'Ekibin tamamlanmamış işi var, durumu "Görevde" kalmalı.';
    } elseif ($acik_is == 0 && $form['durum'] == 'Görevde') {
        $hatalar[] = 'Ekip yalnızca sevk ile "Görevde" olur. Müsait veya Bakımda seçin.';
    }

    if (count($hatalar) == 0) {
        $degerler = [$form['ekip_kodu'], $form['ad'], $form['plaka'], $form['kategori_id'],
                     $form['sef_id'] != '' ? $form['sef_id'] : null, $form['telefon'] != '' ? $form['telefon'] : null, $form['durum']];
        if ($duzenleme) {
            $degerler[] = $id;
            sorgu(
                "UPDATE ekipler SET ekip_kodu = ?, ad = ?, plaka = ?, kategori_id = ?, sef_id = ?, telefon = ?, durum = ? WHERE id = ?",
                $degerler
            );
            mesaj_ekle('basari', $form['ekip_kodu'] . ' güncellendi.');
        } else {
            sorgu(
                "INSERT INTO ekipler (ekip_kodu, ad, plaka, kategori_id, sef_id, telefon, durum) VALUES (?, ?, ?, ?, ?, ?, ?)",
                $degerler
            );
            mesaj_ekle('basari', $form['ekip_kodu'] . ' ekibi eklendi.');
        }
        yonlendir('ekipler.php');
    }
}

$sayfa_basligi = $duzenleme ? 'Ekibi Düzenle' : 'Yeni Ekip';
$aktif_sayfa = 'ekipler';
require 'includes/header.php';
?>

<section class="sayfa-ust">
    <div class="kapsayici">
        <h1><?= $sayfa_basligi ?></h1>
        <p>Ekip, yalnızca kendi uzmanlık alanındaki ihbarlara sevk edilebilir.</p>
    </div>
</section>

<div class="kapsayici sayfa-govde" style="max-width:760px">
    <?php hatalari_goster($hatalar); ?>
    <?php if ($acik_is > 0): ?>
        <div class="uyari uyari-bilgi">Bu ekibin <?= $acik_is ?> tamamlanmamış işi var. İş bitene kadar durumu "Görevde" kalır.</div>
    <?php endif; ?>

    <form class="kart" method="post" novalidate>
        <div class="form-ikili">
            <div class="form-satir">
                <label for="ekip_kodu">Ekip kodu</label>
                <input type="text" id="ekip_kodu" name="ekip_kodu" maxlength="10" value="<?= e($form['ekip_kodu']) ?>" placeholder="FEN-02">
            </div>
            <div class="form-satir">
                <label for="ad">Ekip adı</label>
                <input type="text" id="ad" name="ad" maxlength="80" value="<?= e($form['ad']) ?>" placeholder="Asfalt ve Yama Ekibi">
            </div>
        </div>
        <div class="form-ikili">
            <div class="form-satir">
                <label for="kategori_id">Uzmanlık alanı</label>
                <select id="kategori_id" name="kategori_id">
                    <option value="">Seçiniz</option>
                    <?php foreach ($kategoriler as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= secili($k['id'], $form['kategori_id']) ?>><?= e($k['ad']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-satir">
                <label for="sef_id">Saha şefi</label>
                <select id="sef_id" name="sef_id">
                    <option value="">Atanmadı</option>
                    <?php foreach ($sefler as $s): ?>
                        <option value="<?= $s['id'] ?>" <?= secili($s['id'], $form['sef_id']) ?>><?= e($s['ad_soyad']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-ikili">
            <div class="form-satir">
                <label for="plaka">Araç plakası</label>
                <input type="text" id="plaka" name="plaka" maxlength="15" value="<?= e($form['plaka']) ?>" placeholder="45 FEN 202">
            </div>
            <div class="form-satir">
                <label for="telefon">Telefon</label>
                <input type="tel" id="telefon" name="telefon" value="<?= e($form['telefon']) ?>" placeholder="05XX XXX XX XX">
            </div>
        </div>
        <div class="form-satir">
            <label for="durum">Durum</label>
            <select id="durum" name="durum">
                <?php foreach ($durumlar as $d): ?>
                    <option <?= secili($d, $form['durum']) ?>><?= $d ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="islemler">
            <button type="submit" class="buton"><?= $duzenleme ? 'Değişiklikleri Kaydet' : 'Ekibi Ekle' ?></button>
            <a href="ekipler.php" class="buton buton-gri">Vazgeç</a>
        </div>
    </form>
</div>

<?php require 'includes/footer.php'; ?>
