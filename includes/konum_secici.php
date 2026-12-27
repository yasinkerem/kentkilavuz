<?php
// İhbar formundaki harita: tıklanan yerin enlem ve boylamı gizli alanlara yazılır
?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<div class="form-satir">
    <label>Haritada konum <small>(sorunun olduğu yere dokunun)</small></label>
    <button type="button" id="konum-bul" class="buton buton-cizgili konum-bul"><?= ikon('konum', 18) ?> Konumumu kullan</button>
    <div id="konum-secici" class="harita harita-kucuk"></div>
    <input type="hidden" id="enlem" name="enlem" value="<?= e($form['enlem'] ?? '') ?>">
    <input type="hidden" id="boylam" name="boylam" value="<?= e($form['boylam'] ?? '') ?>">
    <small id="konum-bilgi">Konum seçince ilçe, mahalle ve sokak kendiliğinden dolar.</small>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/js/harita.js?v=2"></script>
