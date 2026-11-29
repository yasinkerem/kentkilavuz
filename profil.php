<?php
require_once 'includes/baslangic.php';

$oturum = giris_zorunlu();
$bilgi = satir_getir("SELECT * FROM kullanicilar WHERE id = ?", [$oturum['id']]);

$bilgi_hatalari = [];
$parola_hatalari = [];

// Kişisel bilgiler formu
if ($_SERVER['REQUEST_METHOD'] == 'POST' && ($_POST['islem'] ?? '') == 'bilgi') {
    $bilgi['ad_soyad'] = trim($_POST['ad_soyad'] ?? '');
    $bilgi['telefon'] = preg_replace('/\D/', '', $_POST['telefon'] ?? '');
    $bilgi['mahalle_id'] = $_POST['mahalle_id'] ?? '';

    if (mb_strlen($bilgi['ad_soyad']) < 5 || strpos($bilgi['ad_soyad'], ' ') === false) {
        $bilgi_hatalari[] = 'Ad ve soyadınızı birlikte yazın.';
    }
    if ($bilgi['telefon'] != '' && !preg_match('/^05\d{9}$/', $bilgi['telefon'])) {
        $bilgi_hatalari[] = 'Telefon numarası 05XX XXX XX XX biçiminde olmalı.';
    }
    if ($bilgi['rol'] == 'vatandas' && !deger_getir("SELECT COUNT(*) FROM mahalleler WHERE id = ?", [$bilgi['mahalle_id']])) {
        $bilgi_hatalari[] = 'Mahallenizi seçin.';
    }

    if (count($bilgi_hatalari) == 0) {
        sorgu(
            "UPDATE kullanicilar SET ad_soyad = ?, telefon = ?, mahalle_id = ? WHERE id = ?",
            [$bilgi['ad_soyad'], $bilgi['telefon'] != '' ? $bilgi['telefon'] : null, $bilgi['mahalle_id'] != '' ? $bilgi['mahalle_id'] : null, $oturum['id']]
        );
        $_SESSION['kullanici']['ad_soyad'] = $bilgi['ad_soyad'];
        $_SESSION['kullanici']['mahalle_id'] = $bilgi['mahalle_id'];
        mesaj_ekle('basari', 'Bilgileriniz güncellendi.');
        yonlendir('profil.php');
    }
}

// Parola değiştirme formu
if ($_SERVER['REQUEST_METHOD'] == 'POST' && ($_POST['islem'] ?? '') == 'parola') {
    $mevcut = $_POST['mevcut_parola'] ?? '';
    $yeni = $_POST['yeni_parola'] ?? '';
    $tekrar = $_POST['yeni_parola_tekrar'] ?? '';

    if (!password_verify($mevcut, $bilgi['parola'])) {
        $parola_hatalari[] = 'Mevcut parolanız hatalı.';
    }
    if (strlen($yeni) < 6 || !preg_match('/[0-9]/', $yeni) || !preg_match('/[a-zA-Z]/', $yeni)) {
        $parola_hatalari[] = 'Yeni parola en az 6 karakter olmalı ve harf ile rakam içermeli.';
    } elseif ($yeni !== $tekrar) {
        $parola_hatalari[] = 'Yeni parolalar birbiriyle aynı değil.';
    } elseif ($yeni === $mevcut) {
        $parola_hatalari[] = 'Yeni parola eskisiyle aynı olamaz.';
    }

    if (count($parola_hatalari) == 0) {
        sorgu("UPDATE kullanicilar SET parola = ? WHERE id = ?", [password_hash($yeni, PASSWORD_DEFAULT), $oturum['id']]);
        mesaj_ekle('basari', 'Parolanız değiştirildi.');
        yonlendir('profil.php');
    }
}

$sayfa_basligi = 'Profilim';
$aktif_sayfa = 'profil';
require 'includes/header.php';
?>

<section class="sayfa-ust">
    <div class="kapsayici panel-ust">
        <span class="avatar"><?= e(bas_harfler($bilgi['ad_soyad'])) ?></span>
        <div>
            <h1>Profilim</h1>
            <p><?= e($bilgi['eposta']) ?> · <?= rol_adi($bilgi['rol']) ?> · Üyelik: <?= tarih_tr($bilgi['kayit_tarihi'], false) ?></p>
        </div>
    </div>
</section>

<div class="kapsayici sayfa-govde">
    <?php mesajlari_goster(); ?>

    <div class="izgara izgara-2" style="align-items:start">
        <form class="kart" method="post" novalidate>
            <input type="hidden" name="islem" value="bilgi">
            <h3>Kişisel bilgiler</h3>
            <?php hatalari_goster($bilgi_hatalari); ?>
            <div class="form-satir">
                <label for="ad_soyad">Ad Soyad</label>
                <input type="text" id="ad_soyad" name="ad_soyad" value="<?= e($bilgi['ad_soyad']) ?>">
            </div>
            <div class="form-satir">
                <label>E-posta</label>
                <input type="email" value="<?= e($bilgi['eposta']) ?>" disabled>
                <small>E-posta adresinizi değiştirmek için yönetici ile iletişime geçin.</small>
            </div>
            <div class="form-satir">
                <label for="telefon">Telefon</label>
                <input type="tel" id="telefon" name="telefon" value="<?= e($bilgi['telefon']) ?>" placeholder="05XX XXX XX XX">
            </div>
            <div class="form-ikili">
                <?php $secili_mahalle_id = $bilgi['mahalle_id']; require 'includes/ilce_mahalle.php'; ?>
            </div>
            <button type="submit" class="buton">Bilgilerimi Kaydet</button>
        </form>

        <form class="kart" method="post" novalidate>
            <input type="hidden" name="islem" value="parola">
            <h3><?= ikon('kilit', 18) ?> Parola değiştir</h3>
            <?php hatalari_goster($parola_hatalari); ?>
            <div class="form-satir">
                <label for="mevcut_parola">Mevcut parola</label>
                <input type="password" id="mevcut_parola" name="mevcut_parola" autocomplete="current-password">
            </div>
            <div class="form-satir">
                <label for="yeni_parola">Yeni parola</label>
                <input type="password" id="yeni_parola" name="yeni_parola" autocomplete="new-password">
            </div>
            <div class="form-satir">
                <label for="yeni_parola_tekrar">Yeni parola (tekrar)</label>
                <input type="password" id="yeni_parola_tekrar" name="yeni_parola_tekrar" autocomplete="new-password">
            </div>
            <button type="submit" class="buton">Parolayı Değiştir</button>
        </form>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
