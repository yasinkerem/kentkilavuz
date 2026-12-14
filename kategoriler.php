<?php
require_once 'includes/baslangic.php';

$oturum = yetki_kontrol(['admin']);

$ikonlar = ['damla' => 'Damla', 'yol' => 'Yol', 'agac' => 'Ağaç', 'simsek' => 'Şimşek', 'cop' => 'Çöp kutusu',
            'kalkan' => 'Kalkan', 'bina' => 'Bina', 'kamyon' => 'Araç', 'uyari' => 'Uyarı'];

// ?id= verilirse sağdaki form düzenleme formu olur
$id = (int) ($_GET['id'] ?? 0);
$duzenleme = false;
$form = ['ad' => '', 'sorumlu_birim' => '', 'aciklama' => '', 'renk' => '#0f5ea8', 'ikon' => 'uyari', 'aktif' => 1];
if ($id > 0) {
    $kayit = satir_getir("SELECT * FROM kategoriler WHERE id = ?", [$id]);
    if ($kayit) {
        $form = $kayit;
        $duzenleme = true;
    }
}
$hatalar = [];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $form['ad'] = trim($_POST['ad'] ?? '');
    $form['sorumlu_birim'] = trim($_POST['sorumlu_birim'] ?? '');
    $form['aciklama'] = trim($_POST['aciklama'] ?? '');
    $form['renk'] = $_POST['renk'] ?? '';
    $form['ikon'] = $_POST['ikon'] ?? '';
    $form['aktif'] = isset($_POST['aktif']) ? 1 : 0;

    if (mb_strlen($form['ad']) < 3) {
        $hatalar[] = 'Kategori adı en az 3 karakter olmalı.';
    } elseif (deger_getir("SELECT COUNT(*) FROM kategoriler WHERE ad = ? AND id <> ?", [$form['ad'], $id])) {
        $hatalar[] = 'Bu adla bir kategori zaten var.';
    }
    if (mb_strlen($form['sorumlu_birim']) < 3) {
        $hatalar[] = 'Sorumlu birimi yazın.';
    }
    if (!preg_match('/^#[0-9a-fA-F]{6}$/', $form['renk'])) {
        $hatalar[] = 'Geçerli bir renk seçin.';
    }
    if (!isset($ikonlar[$form['ikon']])) {
        $hatalar[] = 'Bir ikon seçin.';
    }

    if (count($hatalar) == 0) {
        $degerler = [$form['ad'], $form['sorumlu_birim'], $form['aciklama'], $form['renk'], $form['ikon'], $form['aktif']];
        if ($duzenleme) {
            $degerler[] = $id;
            sorgu("UPDATE kategoriler SET ad = ?, sorumlu_birim = ?, aciklama = ?, renk = ?, ikon = ?, aktif = ? WHERE id = ?", $degerler);
            mesaj_ekle('basari', '"' . $form['ad'] . '" kategorisi güncellendi.');
        } else {
            sorgu("INSERT INTO kategoriler (ad, sorumlu_birim, aciklama, renk, ikon, aktif) VALUES (?, ?, ?, ?, ?, ?)", $degerler);
            mesaj_ekle('basari', '"' . $form['ad'] . '" kategorisi eklendi.');
        }
        yonlendir('kategoriler.php');
    }
}

$kategoriler = satirlar_getir(
    "SELECT k.*,
            (SELECT COUNT(*) FROM ihbarlar i WHERE i.kategori_id = k.id AND i.durum IN ('Bekliyor', 'Ekip Yolda', 'Çalışılıyor', 'Çözüm Onayı Bekliyor')) AS acik,
            (SELECT COUNT(*) FROM ihbarlar i WHERE i.kategori_id = k.id) AS toplam,
            (SELECT COUNT(*) FROM ekipler e WHERE e.kategori_id = k.id) AS ekip
     FROM kategoriler k ORDER BY k.aktif DESC, k.ad"
);

$sayfa_basligi = 'Kategoriler';
$aktif_sayfa = 'kategoriler';
require 'includes/header.php';
?>

<section class="sayfa-ust">
    <div class="kapsayici">
        <h1>Kategori Yönetimi</h1>
        <p>İhbar türlerini ve sorumlu birimleri düzenleyin. Kayıtlı ihbarı olan kategori silinmez, pasife alınır.</p>
    </div>
</section>

<div class="kapsayici sayfa-govde">
    <?php mesajlari_goster(); ?>

    <div class="izgara duzen-sag">
        <div class="tablo-kutu kart" style="padding:0">
            <table class="tablo">
                <tr><th>Kategori</th><th>Sorumlu birim</th><th>İhbar</th><th>Durum</th><th class="sag">İşlemler</th></tr>
                <?php foreach ($kategoriler as $k): ?>
                    <tr>
                        <td>
                            <span class="renk-kutu" style="background:<?= e($k['renk']) ?>"></span><strong><?= e($k['ad']) ?></strong>
                            <small><?= e($k['aciklama'] != '' ? $k['aciklama'] : '-') ?></small>
                        </td>
                        <td><?= e($k['sorumlu_birim']) ?><small><?= $k['ekip'] ?> ekip</small></td>
                        <td><?= $k['acik'] ?> açık<small><?= $k['toplam'] ?> toplam</small></td>
                        <td><?= $k['aktif'] ? '<span class="etiket etiket-cozuldu">Aktif</span>' : '<span class="etiket etiket-iptal">Pasif</span>' ?></td>
                        <td>
                            <div class="islemler" style="justify-content:flex-end">
                                <a href="kategoriler.php?id=<?= $k['id'] ?>" class="buton buton-gri buton-ikon" title="Düzenle"><?= ikon('duzenle', 16) ?></a>
                                <form action="kategori_sil.php" method="post" data-onay="<?= e($k['ad']) ?> kategorisi silinsin mi? Kayıtlı ihbarı varsa pasife alınır.">
                                    <input type="hidden" name="id" value="<?= $k['id'] ?>">
                                    <button type="submit" class="buton buton-tehlike buton-ikon" title="Sil"><?= ikon('sil', 16) ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <form class="kart" method="post" novalidate>
            <h3><?= $duzenleme ? 'Kategoriyi düzenle' : 'Yeni kategori' ?></h3>
            <?php hatalari_goster($hatalar); ?>
            <div class="form-satir">
                <label for="ad">Kategori adı</label>
                <input type="text" id="ad" name="ad" maxlength="60" value="<?= e($form['ad']) ?>">
            </div>
            <div class="form-satir">
                <label for="sorumlu_birim">Sorumlu birim</label>
                <input type="text" id="sorumlu_birim" name="sorumlu_birim" maxlength="80" value="<?= e($form['sorumlu_birim']) ?>" placeholder="Örn: Fen İşleri Müdürlüğü">
            </div>
            <div class="form-satir">
                <label for="aciklama">Açıklama <small>(isteğe bağlı)</small></label>
                <input type="text" id="aciklama" name="aciklama" maxlength="255" value="<?= e($form['aciklama']) ?>">
            </div>
            <div class="form-ikili">
                <div class="form-satir">
                    <label for="renk">Renk</label>
                    <input type="color" id="renk" name="renk" value="<?= e($form['renk']) ?>">
                </div>
                <div class="form-satir">
                    <label for="ikon">İkon</label>
                    <select id="ikon" name="ikon">
                        <?php foreach ($ikonlar as $kod => $ad): ?>
                            <option value="<?= $kod ?>" <?= secili($kod, $form['ikon']) ?>><?= $ad ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <label class="onay-kutusu bosluk-alt">
                <input type="checkbox" name="aktif" <?= $form['aktif'] ? 'checked' : '' ?>> Aktif (yeni ihbarlarda seçilebilir)
            </label>
            <div class="islemler">
                <button type="submit" class="buton"><?= $duzenleme ? 'Kaydet' : 'Ekle' ?></button>
                <?php if ($duzenleme): ?>
                    <a href="kategoriler.php" class="buton buton-gri">Vazgeç</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
