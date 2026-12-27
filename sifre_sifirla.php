<?php
require_once 'includes/baslangic.php';

// Kod ekranda gösterildiği için yayında kapalıdır, yoksa herkes başkasının parolasını değiştirebilir
if (YAYINDA) {
    mesaj_ekle('bilgi', 'Şifre sıfırlama şu anda kapalıdır. Lütfen iletişim formundan bize yazın.');
    yonlendir('giris.php');
}

if (giris_yapmis_mi()) {
    yonlendir('panel.php');
}

$hatalar = [];
$eposta = trim(mb_strtolower($_POST['eposta'] ?? ($_GET['eposta'] ?? '')));

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $kod = trim($_POST['kod'] ?? '');
    $yeni = $_POST['yeni_parola'] ?? '';
    $tekrar = $_POST['yeni_parola_tekrar'] ?? '';

    $kullanici = satir_getir("SELECT id, sifirlama_kodu, sifirlama_bitis FROM kullanicilar WHERE eposta = ? AND aktif = 1", [$eposta]);

    // Kod doğru mu ve süresi geçmemiş mi?
    if (!$kullanici || !$kullanici['sifirlama_kodu'] || $kullanici['sifirlama_kodu'] !== $kod) {
        $hatalar[] = 'E-posta veya sıfırlama kodu hatalı.';
    } elseif (strtotime($kullanici['sifirlama_bitis']) < time()) {
        $hatalar[] = 'Kodun süresi dolmuş. Yeni kod oluşturun.';
    }
    if (strlen($yeni) < 6 || !preg_match('/[0-9]/', $yeni) || !preg_match('/[a-zA-Z]/', $yeni)) {
        $hatalar[] = 'Yeni parola en az 6 karakter olmalı ve harf ile rakam içermeli.';
    } elseif ($yeni !== $tekrar) {
        $hatalar[] = 'Parolalar birbiriyle aynı değil.';
    }

    if (count($hatalar) == 0) {
        // Kod bir kez kullanılır, sonra silinir
        sorgu(
            "UPDATE kullanicilar SET parola = ?, sifirlama_kodu = NULL, sifirlama_bitis = NULL WHERE id = ?",
            [password_hash($yeni, PASSWORD_DEFAULT), $kullanici['id']]
        );
        mesaj_ekle('basari', 'Parolanız yenilendi. Yeni parolanızla giriş yapabilirsiniz.');
        yonlendir('giris.php?eposta=' . urlencode($eposta));
    }
}

$sayfa_basligi = 'Parola Yenile';
require 'includes/header.php';
?>

<div class="yetki-sayfa">
    <div class="kapsayici">
        <div class="kart yetki-kutu">
            <h1>Parola Yenile</h1>
            <p>Size verilen 6 haneli kodu ve yeni parolanızı yazın.</p>

            <?php mesajlari_goster(); ?>
            <?php hatalari_goster($hatalar); ?>

            <form method="post" novalidate>
                <div class="form-satir">
                    <label for="eposta">E-posta</label>
                    <input type="email" id="eposta" name="eposta" value="<?= e($eposta) ?>">
                </div>
                <div class="form-satir">
                    <label for="kod">Sıfırlama kodu</label>
                    <input type="text" id="kod" name="kod" maxlength="6" inputmode="numeric" autocomplete="one-time-code">
                </div>
                <div class="form-satir">
                    <label for="yeni_parola">Yeni parola</label>
                    <input type="password" id="yeni_parola" name="yeni_parola" autocomplete="new-password">
                    <small>En az 6 karakter, harf ve rakam</small>
                </div>
                <div class="form-satir">
                    <label for="yeni_parola_tekrar">Yeni parola (tekrar)</label>
                    <input type="password" id="yeni_parola_tekrar" name="yeni_parola_tekrar" autocomplete="new-password">
                </div>
                <button type="submit" class="buton buton-tam buton-buyuk">Parolayı Yenile</button>
            </form>

            <p class="yetki-alt"><a href="sifremi_unuttum.php">Yeni kod oluştur</a></p>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
