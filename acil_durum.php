<?php
require_once 'includes/baslangic.php';

$oturum = yetki_kontrol(['admin', 'operator']);

$seviyeler = ['Bilgi', 'Uyarı', 'Kritik'];
$form = ['ihbar_id' => (int) ($_GET['ihbar_id'] ?? 0), 'seviye' => 'Kritik', 'baslik' => '', 'mesaj' => ''];
$hatalar = [];

// Uyarı başlatılabilecek ihbarlar: açık ve "Acil" öncelikli
$acil_ihbarlar = satirlar_getir(
    "SELECT i.id, i.takip_no, i.baslik, m.ad AS mahalle
     FROM ihbarlar i JOIN mahalleler m ON m.id = i.mahalle_id
     WHERE i.oncelik = 'Acil' AND i.durum IN ('Bekliyor', 'Ekip Yolda', 'Çalışılıyor', 'Çözüm Onayı Bekliyor')
     ORDER BY i.olusturma_tarihi DESC"
);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $form['ihbar_id'] = (int) ($_POST['ihbar_id'] ?? 0);
    $form['seviye'] = $_POST['seviye'] ?? '';
    $form['baslik'] = trim($_POST['baslik'] ?? '');
    $form['mesaj'] = trim($_POST['mesaj'] ?? '');

    $ihbar = satir_getir("SELECT id, oncelik, durum FROM ihbarlar WHERE id = ?", [$form['ihbar_id']]);

    // İş kuralı: acil uyarı yalnızca açık ve "Acil" öncelikli ihbar için başlatılabilir
    if (!$ihbar) {
        $hatalar[] = 'Uyarının ilgili olduğu ihbarı seçin.';
    } elseif ($ihbar['oncelik'] != 'Acil') {
        $hatalar[] = 'Acil uyarı yalnızca "Acil" öncelikli ihbar için başlatılabilir.';
    } elseif (in_array($ihbar['durum'], ['Çözüldü', 'İptal'])) {
        $hatalar[] = 'Kapanmış bir ihbar için acil uyarı başlatılamaz.';
    }
    if (!in_array($form['seviye'], $seviyeler)) {
        $hatalar[] = 'Uyarı seviyesini seçin.';
    }
    if (mb_strlen($form['baslik']) < 5) {
        $hatalar[] = 'Başlık en az 5 karakter olmalı.';
    }
    if (mb_strlen($form['mesaj']) < 10) {
        $hatalar[] = 'Mesaj en az 10 karakter olmalı.';
    }

    if (count($hatalar) == 0) {
        sorgu(
            "INSERT INTO acil_durumlar (ihbar_id, baslatan_id, baslik, mesaj, seviye) VALUES (?, ?, ?, ?, ?)",
            [$form['ihbar_id'], $oturum['id'], $form['baslik'], $form['mesaj'], $form['seviye']]
        );
        yonlendir('acil_durum.php?yeni=' . mysqli_insert_id($baglanti));
    }
}

// Yeni başlatılan uyarı ekranda büyük gösterilir ve sesli çalar
$yeni = satir_getir(
    "SELECT a.*, i.takip_no FROM acil_durumlar a LEFT JOIN ihbarlar i ON i.id = a.ihbar_id WHERE a.id = ?",
    [(int) ($_GET['yeni'] ?? 0)]
);

$gecmis = satirlar_getir(
    "SELECT a.*, i.takip_no, i.durum, u.ad_soyad AS baslatan
     FROM acil_durumlar a
     LEFT JOIN ihbarlar i ON i.id = a.ihbar_id
     JOIN kullanicilar u ON u.id = a.baslatan_id
     ORDER BY a.tarih DESC LIMIT 20"
);

$sayfa_basligi = 'Acil Durum';
$aktif_sayfa = 'acil';
require 'includes/header.php';
?>

<section class="sayfa-ust sayfa-ust-acil">
    <div class="kapsayici">
        <h1><?= ikon('uyari', 30) ?> Acil Durum Yönetimi</h1>
        <p>Can ve mal güvenliğini tehdit eden ihbarlar için tüm personele uyarı başlatın.</p>
    </div>
</section>

<div class="kapsayici sayfa-govde">
    <?php if ($yeni): ?>
        <div class="acil-pano acil-<?= $yeni['seviye'] == 'Kritik' ? 'kritik' : 'uyari' ?>" id="acil-pano" data-ses="1">
            <strong><?= e($yeni['seviye']) ?>: <?= e($yeni['baslik']) ?></strong>
            <p><?= e($yeni['mesaj']) ?></p>
            <small><?= e($yeni['takip_no'] ?? '') ?> · <?= tarih_tr($yeni['tarih']) ?></small>
            <button type="button" class="buton buton-beyaz buton-kucuk" id="ses-cal">Sesli uyarıyı tekrar çal</button>
        </div>
    <?php endif; ?>

    <div class="izgara duzen-sag">
        <div class="kart">
            <h3>Son uyarılar</h3>
            <?php if (count($gecmis) == 0): ?>
                <p style="color:var(--yazi-soluk);margin:0">Henüz acil uyarı başlatılmadı.</p>
            <?php endif; ?>
            <?php foreach ($gecmis as $a): ?>
                <div class="yorum">
                    <?= acil_seviye_etiketi($a['seviye']) ?>
                    <div>
                        <strong><?= e($a['baslik']) ?></strong>
                        <div class="yorum-ust">
                            <?php if ($a['ihbar_id']): ?>
                                <a href="ihbar_detay.php?id=<?= $a['ihbar_id'] ?>"><?= e($a['takip_no']) ?></a> (<?= e($a['durum']) ?>) ·
                            <?php endif; ?>
                            <?= e($a['baslatan']) ?> · <?= tarih_tr($a['tarih']) ?>
                        </div>
                        <p><?= e($a['mesaj']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <form class="kart" method="post" novalidate>
            <h3>Yeni uyarı başlat</h3>
            <?php hatalari_goster($hatalar); ?>
            <?php if (count($acil_ihbarlar) == 0): ?>
                <div class="uyari uyari-bilgi">Şu anda açık ve "Acil" öncelikli ihbar yok.</div>
            <?php endif; ?>
            <div class="form-satir">
                <label for="ihbar_id">İhbar <small>(açık ve Acil öncelikli)</small></label>
                <select id="ihbar_id" name="ihbar_id">
                    <option value="">Seçiniz</option>
                    <?php foreach ($acil_ihbarlar as $i): ?>
                        <option value="<?= $i['id'] ?>" <?= secili($i['id'], $form['ihbar_id']) ?>><?= e($i['takip_no']) ?> - <?= e($i['baslik']) ?> (<?= e($i['mahalle']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-satir">
                <label for="seviye">Seviye</label>
                <select id="seviye" name="seviye">
                    <?php foreach ($seviyeler as $s): ?>
                        <option <?= secili($s, $form['seviye']) ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-satir">
                <label for="baslik">Başlık</label>
                <input type="text" id="baslik" name="baslik" maxlength="120" value="<?= e($form['baslik']) ?>" placeholder="Örn: Ana boru patlağı">
            </div>
            <div class="form-satir">
                <label for="mesaj">Mesaj</label>
                <textarea id="mesaj" name="mesaj" rows="3" maxlength="255" data-sayac="10"><?= e($form['mesaj']) ?></textarea>
            </div>
            <button type="submit" class="buton buton-tehlike buton-tam"><?= ikon('uyari', 18) ?> Uyarıyı Başlat</button>
        </form>
    </div>
</div>

<?php require 'includes/footer.php'; ?>
