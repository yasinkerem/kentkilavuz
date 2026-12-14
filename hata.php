<?php
require_once 'includes/baslangic.php';

// Beklenmeyen bir hata olduğunda kullanıcı bu sayfayı görür, ayrıntılar log dosyasına yazılır
if (!headers_sent()) {
    http_response_code(500);
}
$sayfa_basligi = 'Bir hata oluştu';
require 'includes/header.php';
?>

<div class="kapsayici hata-sayfa">
    <div class="kart bos-durum">
        <strong class="hata-kod">500</strong>
        <h1>Bir hata oluştu</h1>
        <p>İşleminiz tamamlanamadı. Lütfen biraz sonra tekrar deneyin. Sorun devam ederse iletişim formundan bize bildirin.</p>
        <div class="islemler" style="justify-content:center">
            <a href="index.php" class="buton">Ana sayfaya dön</a>
            <a href="iletisim.php" class="buton buton-gri">İletişim</a>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
