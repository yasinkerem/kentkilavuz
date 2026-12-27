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

$hata = '';
$eposta = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $eposta = trim(mb_strtolower($_POST['eposta'] ?? ''));

    if (!filter_var($eposta, FILTER_VALIDATE_EMAIL)) {
        $hata = 'Geçerli bir e-posta adresi girin.';
    } else {
        $kullanici = satir_getir("SELECT id, aktif FROM kullanicilar WHERE eposta = ?", [$eposta]);

        if (!$kullanici || $kullanici['aktif'] == 0) {
            $hata = 'Bu e-posta adresiyle kayıtlı aktif bir hesap bulunamadı.';
        } else {
            // 6 haneli kod üretilir, 15 dakika geçerlidir
            $kod = (string) random_int(100000, 999999);
            $bitis = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            sorgu("UPDATE kullanicilar SET sifirlama_kodu = ?, sifirlama_bitis = ? WHERE id = ?", [$kod, $bitis, $kullanici['id']]);

            // E-posta gönderimi proje kapsamında olmadığı için kod ekranda gösterilir
            mesaj_ekle('bilgi', 'Sıfırlama kodunuz: ' . $kod . ' (15 dakika geçerli). Gerçek sistemde bu kod e-postanıza gönderilir.');
            yonlendir('sifre_sifirla.php?eposta=' . urlencode($eposta));
        }
    }
}

$sayfa_basligi = 'Şifremi Unuttum';
require 'includes/header.php';
?>

<div class="yetki-sayfa">
    <div class="kapsayici">
        <div class="kart yetki-kutu">
            <h1>Şifremi Unuttum</h1>
            <p>Hesabınızın e-posta adresini yazın, parolanızı yenilemek için bir kod oluşturalım.</p>

            <?php if ($hata): ?>
                <div class="uyari uyari-hata"><?= e($hata) ?></div>
            <?php endif; ?>

            <form method="post">
                <div class="form-satir">
                    <label for="eposta">E-posta</label>
                    <input type="email" id="eposta" name="eposta" value="<?= e($eposta) ?>" required autofocus>
                </div>
                <button type="submit" class="buton buton-tam buton-buyuk">Kod Oluştur</button>
            </form>

            <p class="yetki-alt"><a href="giris.php">Giriş sayfasına dön</a></p>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
