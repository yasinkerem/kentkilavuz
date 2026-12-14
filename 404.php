<?php
require_once 'includes/baslangic.php';

http_response_code(404);
$sayfa_basligi = 'Sayfa bulunamadı';
require 'includes/header.php';
?>

<div class="kapsayici hata-sayfa">
    <div class="kart bos-durum">
        <strong class="hata-kod">404</strong>
        <h1>Sayfa bulunamadı</h1>
        <p>Aradığınız sayfa ya da kayıt yok, taşınmış olabilir veya görüntüleme yetkiniz bulunmuyor.</p>
        <div class="islemler" style="justify-content:center">
            <a href="index.php" class="buton">Ana sayfaya dön</a>
            <a href="ihbar_sorgula.php" class="buton buton-gri">İhbar sorgula</a>
        </div>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
