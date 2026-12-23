<?php
require_once 'includes/baslangic.php';

$oturum = yetki_kontrol(['vatandas']);

$id = (int) ($_GET['id'] ?? 0);
$ihbar = satir_getir("SELECT * FROM ihbarlar WHERE id = ? AND kullanici_id = ?", [$id, $oturum['id']]);

if (!$ihbar) {
    mesaj_ekle('hata', 'İhbar bulunamadı.');
    yonlendir('ihbarlarim.php');
}
if (!in_array($ihbar['durum'], ['Onay Bekliyor', 'Bekliyor'])) {
    mesaj_ekle('hata', 'Ekip yönlendirilen ihbarlar düzenlenemez.');
    yonlendir('ihbar_detay.php?id=' . $id);
}

$kategoriler = satirlar_getir("SELECT * FROM kategoriler WHERE aktif = 1 ORDER BY id");
$form = $ihbar;
$hatalar = [];
$yakin_ihbar = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $hatalar = ihbar_formunu_oku($form);

    // Konum ya da tür değiştiyse 150 m kuralı tekrar kontrol edilir (ihbarın kendisi hariç)
    if (count($hatalar) == 0) {
        $yakin_ihbar = yakindaki_acik_ihbar($form['kategori_id'], $form['enlem'], $form['boylam'], $id);
    }

    $mevcut = ihbar_fotolari($id);
    $kaldirilacak = array_map('intval', (array) ($_POST['foto_kaldir'] ?? []));
    $yollar = [];
    if (count($hatalar) == 0 && !$yakin_ihbar) {
        $dosyalar = yuklenen_dosyalar('foto');
        $kalan = 0;
        foreach ($mevcut as $m) {
            if (!in_array((int) $m['id'], $kaldirilacak)) {
                $kalan++;
            }
        }
        if ($kalan + count($dosyalar) > AZAMI_FOTO) {
            $hatalar[] = 'Bir ihbara en fazla ' . AZAMI_FOTO . ' fotoğraf eklenebilir.';
        } elseif (count($dosyalar) > 0) {
            $foto_hatasi = '';
            $yollar = fotolari_yukle($dosyalar, $foto_hatasi);
            if ($yollar === false) {
                $yollar = [];
                $hatalar[] = $foto_hatasi;
            }
        }
    }

    if (count($hatalar) == 0 && !$yakin_ihbar) {
        sorgu(
            "UPDATE ihbarlar SET kategori_id = ?, mahalle_id = ?, baslik = ?, aciklama = ?, adres = ?,
                    oncelik = ?, enlem = ?, boylam = ?, durum = 'Onay Bekliyor', inceleme_notu = NULL, guncelleme_tarihi = NOW()
             WHERE id = ?",
            [$form['kategori_id'], $form['mahalle_id'], $form['baslik'], $form['aciklama'], $form['adres'],
             $form['oncelik'], $form['enlem'], $form['boylam'], $id]
        );

        foreach ($mevcut as $m) {
            if (in_array((int) $m['id'], $kaldirilacak)) {
                sorgu("DELETE FROM ihbar_fotolari WHERE id = ?", [$m['id']]);
                foto_sil($m['yol']);
            }
        }
        fotolari_kaydet($id, $yollar);

        // Değişen içerik operatör görmeden yayında kalmasın diye ihbar yeniden onaya döner
        mesaj_ekle('basari', 'İhbarınız güncellendi ve yeniden operatör onayına gönderildi.');
        yonlendir('ihbar_detay.php?id=' . $id);
    }
}

$mevcut_fotolar = ihbar_fotolari($id);
$sayfa_basligi = 'İhbarı Düzenle';
$aktif_sayfa = 'ihbarlarim';
require 'includes/header.php';
?>

<section class="sayfa-ust">
    <div class="kapsayici">
        <h1>İhbarı Düzenle</h1>
        <p><?= e($ihbar['takip_no']) ?> · Ekip yönlendirilene kadar bilgileri değiştirebilirsiniz.</p>
    </div>
</section>

<div class="kapsayici sayfa-govde" style="max-width:900px">
    <?php
    $duzenleme = true;
    require 'includes/ihbar_formu.php';
    ?>
</div>

<?php require 'includes/footer.php'; ?>
