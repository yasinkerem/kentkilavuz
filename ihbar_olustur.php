<?php
require_once 'includes/baslangic.php';

$oturum = yetki_kontrol(['vatandas']);

$kategoriler = satirlar_getir("SELECT * FROM kategoriler WHERE aktif = 1 ORDER BY id");
$form = [
    'kategori_id' => '', 'mahalle_id' => $oturum['mahalle_id'], 'baslik' => '',
    'aciklama' => '', 'adres' => '', 'oncelik' => 'Normal', 'foto' => '',
    'enlem' => '', 'boylam' => '',
];
$hatalar = [];
$yakin_ihbar = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $hatalar = ihbar_formunu_oku($form);

    // İş kuralı 2: 150 m içinde aynı türde açık ihbar varsa yeni kayıt açılmaz
    if (count($hatalar) == 0) {
        $yakin_ihbar = yakindaki_acik_ihbar($form['kategori_id'], $form['enlem'], $form['boylam']);
    }

    $yollar = [];
    if (count($hatalar) == 0 && !$yakin_ihbar) {
        $dosyalar = yuklenen_dosyalar('foto');
        if (count($dosyalar) > AZAMI_FOTO) {
            $hatalar[] = 'En fazla ' . AZAMI_FOTO . ' fotoğraf ekleyebilirsiniz.';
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
        $takip_no = takip_no_uret();

        // Yeni ihbar "Onay Bekliyor" durumunda açılır, operatör onaylayınca yayına girer
        sorgu(
            "INSERT INTO ihbarlar (takip_no, kullanici_id, kategori_id, mahalle_id, baslik, aciklama, adres, enlem, boylam, oncelik, durum)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Onay Bekliyor')",
            [$takip_no, $oturum['id'], $form['kategori_id'], $form['mahalle_id'], $form['baslik'],
             $form['aciklama'], $form['adres'], $form['enlem'], $form['boylam'], $form['oncelik']]
        );
        $yeni_id = mysqli_insert_id($baglanti);
        fotolari_kaydet($yeni_id, $yollar);

        // KentPuan burada verilmez: ihbar çözülüp operatör onaylayınca eklenir
        mesaj_ekle('basari', 'İhbarınız alındı ve operatör onayına gönderildi. Takip numaranız: ' . $takip_no . '. Onaylanınca yayına girer, çözülünce KentPuan kazanırsınız.');
        yonlendir('ihbar_detay.php?id=' . $yeni_id);
    }
}

$sayfa_basligi = 'İhbar Oluştur';
$aktif_sayfa = 'olustur';
require 'includes/header.php';
?>

<section class="sayfa-ust">
    <div class="kapsayici">
        <h1>Yeni İhbar</h1>
        <p>Bildirdiğiniz sorun, türüne göre ilgili belediye birimine iletilecek.</p>
    </div>
</section>

<div class="kapsayici sayfa-govde" style="max-width:900px">
    <?php
    $duzenleme = false;
    require 'includes/ihbar_formu.php';
    ?>
</div>

<?php require 'includes/footer.php'; ?>
