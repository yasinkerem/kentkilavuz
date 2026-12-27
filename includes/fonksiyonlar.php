<?php
// ---------- Veritabanı yardımcıları ----------

// Hazırlanmış sorgu (prepared statement) çalıştırır. Tüm parametreler string olarak bağlanır.
function sorgu($sql, $parametreler = [])
{
    global $baglanti;
    $komut = mysqli_prepare($baglanti, $sql);
    if (count($parametreler) > 0) {
        $tipler = str_repeat('s', count($parametreler));
        mysqli_stmt_bind_param($komut, $tipler, ...$parametreler);
    }
    mysqli_stmt_execute($komut);
    return $komut;
}

function satir_getir($sql, $parametreler = [])
{
    $sonuc = mysqli_stmt_get_result(sorgu($sql, $parametreler));
    $satir = mysqli_fetch_assoc($sonuc);
    return $satir ? $satir : null;
}

function satirlar_getir($sql, $parametreler = [])
{
    $sonuc = mysqli_stmt_get_result(sorgu($sql, $parametreler));
    return mysqli_fetch_all($sonuc, MYSQLI_ASSOC);
}

function deger_getir($sql, $parametreler = [])
{
    $sonuc = mysqli_stmt_get_result(sorgu($sql, $parametreler));
    $satir = mysqli_fetch_row($sonuc);
    return $satir ? $satir[0] : null;
}

// ---------- Hata yönetimi ----------

// Yakalanmayan hata: ayrıntı log dosyasına yazılır, kullanıcı sade bir hata sayfası görür
function hata_yakala($hata)
{
    error_log('KentKılavuz hata: ' . $hata->getMessage() . ' - ' . $hata->getFile() . ':' . $hata->getLine());
    require __DIR__ . '/../hata.php';
    exit;
}

// ---------- Genel yardımcılar ----------

function e($metin)
{
    return htmlspecialchars((string) $metin, ENT_QUOTES, 'UTF-8');
}

function yonlendir($sayfa)
{
    header('Location: ' . $sayfa);
    exit;
}

// Form hatalıysa kullanıcının yazdıklarını geri doldurmak için
function eski($alan, $varsayilan = '')
{
    return e($_POST[$alan] ?? $varsayilan);
}

function mesaj_ekle($tur, $metin)
{
    $_SESSION['mesajlar'][] = ['tur' => $tur, 'metin' => $metin];
}

function mesajlari_goster()
{
    if (empty($_SESSION['mesajlar'])) {
        return;
    }
    foreach ($_SESSION['mesajlar'] as $m) {
        echo '<div class="uyari uyari-' . e($m['tur']) . '">' . e($m['metin']) . '</div>';
    }
    unset($_SESSION['mesajlar']);
}

function hatalari_goster($hatalar)
{
    if (count($hatalar) == 0) {
        return;
    }
    echo '<div class="uyari uyari-hata"><strong>Lütfen aşağıdakileri düzeltin:</strong><ul>';
    foreach ($hatalar as $hata) {
        echo '<li>' . e($hata) . '</li>';
    }
    echo '</ul></div>';
}

// ---------- Form yardımcıları ----------

function secili($deger1, $deger2)
{
    return (string) $deger1 === (string) $deger2 ? 'selected' : '';
}

function mahalle_secenekleri($secili_id = '')
{
    $mahalleler = satirlar_getir("SELECT id, ilce, ad FROM mahalleler ORDER BY ilce, ad");
    $html = '';
    $onceki_ilce = '';
    foreach ($mahalleler as $m) {
        if ($m['ilce'] != $onceki_ilce) {
            if ($onceki_ilce != '') $html .= '</optgroup>';
            $html .= '<optgroup label="' . e($m['ilce']) . '">';
            $onceki_ilce = $m['ilce'];
        }
        $html .= '<option value="' . $m['id'] . '" ' . secili($m['id'], $secili_id) . '>' . e($m['ad']) . '</option>';
    }
    return $html . '</optgroup>';
}

// ---------- Sayfalama ----------

// Bulunulan sayfayı ve LIMIT/OFFSET değerlerini hesaplar
function sayfalama($toplam, $sayfa_basina = 10)
{
    $toplam_sayfa = max(1, (int) ceil($toplam / $sayfa_basina));
    $sayfa = (int) ($_GET['sayfa'] ?? 1);
    if ($sayfa < 1) $sayfa = 1;
    if ($sayfa > $toplam_sayfa) $sayfa = $toplam_sayfa;

    return [
        'sayfa' => $sayfa,
        'toplam_sayfa' => $toplam_sayfa,
        'limit' => $sayfa_basina,
        'offset' => ($sayfa - 1) * $sayfa_basina,
    ];
}

// Sayfa bağlantılarını yazar, filtreler bağlantıda korunur
function sayfa_linkleri($s)
{
    if ($s['toplam_sayfa'] <= 1) {
        return;
    }
    echo '<nav class="sayfalama">';
    for ($i = 1; $i <= $s['toplam_sayfa']; $i++) {
        $parametreler = $_GET;
        $parametreler['sayfa'] = $i;
        $adres = '?' . http_build_query($parametreler);
        if ($i == $s['sayfa']) {
            echo '<span class="aktif">' . $i . '</span>';
        } else {
            echo '<a href="' . e($adres) . '">' . $i . '</a>';
        }
    }
    echo '</nav>';
}

// ---------- Konum ----------

// İş kuralı 1: koordinat Manisa merkez (Şehzadeler, Yunusemre) sınırları içinde mi?
// Kutu İzmir'i içine almayacak kadar dar tutuldu. Aynı değerler harita.js dosyasında da var.
function manisa_icinde_mi($enlem, $boylam)
{
    return $enlem >= 38.50 && $enlem <= 38.80 && $boylam >= 27.25 && $boylam <= 27.60;
}

// İki nokta arasındaki mesafe (metre), Haversine formülü
function mesafe_metre($enlem1, $boylam1, $enlem2, $boylam2)
{
    $dunya_yaricapi = 6371000;
    $enlem_farki = deg2rad($enlem2 - $enlem1);
    $boylam_farki = deg2rad($boylam2 - $boylam1);

    $a = sin($enlem_farki / 2) * sin($enlem_farki / 2)
        + cos(deg2rad($enlem1)) * cos(deg2rad($enlem2)) * sin($boylam_farki / 2) * sin($boylam_farki / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $dunya_yaricapi * $c;
}

// İş kuralı 2: 150 m içinde aynı kategoride açık ihbar varsa onu döndürür
function yakindaki_acik_ihbar($kategori_id, $enlem, $boylam, $haric_id = 0)
{
    $acik_ihbarlar = satirlar_getir(
        "SELECT id, takip_no, baslik, enlem, boylam FROM ihbarlar
         WHERE kategori_id = ? AND id <> ? AND durum NOT IN ('Çözüldü', 'İptal', 'Onay Bekliyor')",
        [$kategori_id, $haric_id]
    );
    foreach ($acik_ihbarlar as $ihbar) {
        if (mesafe_metre($enlem, $boylam, $ihbar['enlem'], $ihbar['boylam']) <= 150) {
            return $ihbar;
        }
    }
    return null;
}

// ---------- Oturum ----------

function giris_yapmis_mi()
{
    return isset($_SESSION['kullanici']);
}

function aktif_kullanici()
{
    return $_SESSION['kullanici'] ?? null;
}

function giris_zorunlu()
{
    if (!giris_yapmis_mi()) {
        mesaj_ekle('bilgi', 'Bu sayfayı görmek için giriş yapmalısınız.');
        yonlendir('giris.php');
    }
    return aktif_kullanici();
}

function rol_adi($rol)
{
    $roller = [
        'admin' => 'Yönetici',
        'operator' => 'Operatör',
        'saha' => 'Saha Şefi',
        'vatandas' => 'Vatandaş',
    ];
    return $roller[$rol] ?? $rol;
}

// ---------- Yetkilendirme ----------

// Sayfayı yalnızca verilen rollere açar, diğerlerine 403 sayfası gösterir
function yetki_kontrol($izinli_roller)
{
    $kullanici = giris_zorunlu();
    if (!in_array($kullanici['rol'], $izinli_roller)) {
        http_response_code(403);
        $sayfa_basligi = 'Yetkisiz Erişim';
        require __DIR__ . '/header.php';
        require __DIR__ . '/yetkisiz.php';
        require __DIR__ . '/footer.php';
        exit;
    }
    return $kullanici;
}

// İş kuralı 6: verilen kullanıcı sistemdeki tek aktif yönetici mi?
function son_yonetici_mi($kullanici_id)
{
    $kullanici = satir_getir("SELECT rol, aktif FROM kullanicilar WHERE id = ?", [$kullanici_id]);
    if (!$kullanici || $kullanici['rol'] != 'admin' || $kullanici['aktif'] == 0) {
        return false;
    }
    return deger_getir("SELECT COUNT(*) FROM kullanicilar WHERE rol = 'admin' AND aktif = 1") <= 1;
}

function rol_menusu($rol)
{
    $menuler = [
        'vatandas' => [
            'panel' => ['panel.php', 'Panelim'],
            'olustur' => ['ihbar_olustur.php', 'İhbar Oluştur'],
            'ihbarlarim' => ['ihbarlarim.php', 'İhbarlarım'],
            'tum' => ['tum_ihbarlar.php', 'Tüm İhbarlar'],
            'mahallem' => ['mahallem.php', 'Mahallem'],
            'sorgula' => ['ihbar_sorgula.php', 'İhbar Sorgula'],
            'yardim' => ['yardim.php', 'Yardım'],
        ],
        'operator' => [
            'panel' => ['panel.php', 'Panel'],
            'onay' => ['onay_merkezi.php', 'Onay Merkezi'],
            'ihbarlar' => ['ihbarlar.php', 'İhbarlar'],
            'harita' => ['harita.php', 'Harita'],
            'sevk' => ['sevk.php', 'Ekip Sevk'],
            'raporlar' => ['raporlar.php', 'Raporlar'],
            'sorgula' => ['ihbar_sorgula.php', 'İhbar Sorgula'],
            'yardim' => ['yardim.php', 'Yardım'],
        ],
        'saha' => [
            'panel' => ['panel.php', 'Panel'],
            'isler' => ['is_emirlerim.php', 'İş Emirlerim'],
            'harita' => ['harita.php', 'Harita'],
            'sorgula' => ['ihbar_sorgula.php', 'İhbar Sorgula'],
            'yardim' => ['yardim.php', 'Yardım'],
        ],
        'admin' => [
            'panel' => ['panel.php', 'Panel'],
            'onay' => ['onay_merkezi.php', 'Onay Merkezi'],
            'ihbarlar' => ['ihbarlar.php', 'İhbarlar'],
            'harita' => ['harita.php', 'Harita'],
            'kullanicilar' => ['kullanicilar.php', 'Kullanıcılar'],
            'kategoriler' => ['kategoriler.php', 'Kategoriler'],
            'ekipler' => ['ekipler.php', 'Ekipler'],
            'raporlar' => ['raporlar.php', 'Raporlar'],
            'mesajlar' => ['mesajlar.php', 'Mesajlar'],
        ],
    ];
    return $menuler[$rol] ?? [];
}

function okunmamis_mesaj_sayisi()
{
    return (int) deger_getir("SELECT COUNT(*) FROM iletisim_mesajlari WHERE okundu = 0");
}
