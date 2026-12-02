<?php
// İlçe ve mahalle seçim kutuları. Çağıran sayfa önce $secili_mahalle_id değişkenini verir.
// İlçe değişince mahalle listesi site.js ile api/mahalleler.php'den yenilenir.
$ilce_listesi = satirlar_getir("SELECT DISTINCT ilce FROM mahalleler ORDER BY ilce");

$secili_ilce = '';
if ($secili_mahalle_id) {
    $secili_ilce = (string) deger_getir("SELECT ilce FROM mahalleler WHERE id = ?", [$secili_mahalle_id]);
}
$ilcenin_mahalleleri = satirlar_getir("SELECT id, ad, enlem, boylam FROM mahalleler WHERE ilce = ? ORDER BY ad", [$secili_ilce]);
?>
<div class="form-satir">
    <label for="ilce">İlçe</label>
    <select id="ilce" name="ilce">
        <option value="">Seçiniz</option>
        <?php foreach ($ilce_listesi as $i): ?>
            <option <?= secili($i['ilce'], $secili_ilce) ?>><?= e($i['ilce']) ?></option>
        <?php endforeach; ?>
    </select>
</div>
<div class="form-satir">
    <label for="mahalle_id">Mahalle</label>
    <select id="mahalle_id" name="mahalle_id">
        <option value=""><?= $secili_ilce ? 'Seçiniz' : 'Önce ilçe seçin' ?></option>
        <?php foreach ($ilcenin_mahalleleri as $m): ?>
            <option value="<?= $m['id'] ?>" data-enlem="<?= $m['enlem'] ?>" data-boylam="<?= $m['boylam'] ?>" <?= secili($m['id'], $secili_mahalle_id) ?>><?= e($m['ad']) ?></option>
        <?php endforeach; ?>
    </select>
</div>
