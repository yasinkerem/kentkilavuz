<?php
require_once __DIR__ . '/../includes/baslangic.php';

// Haritada seçilen noktanın mahallesini JSON olarak döndürür: api/konum.php?enlem=38.61&boylam=27.42&ad=Peker
$enlem = (float) ($_GET['enlem'] ?? 0);
$boylam = (float) ($_GET['boylam'] ?? 0);
$ad = trim($_GET['ad'] ?? '');

$sonuc = null;
if (manisa_icinde_mi($enlem, $boylam)) {
    // Önce adres servisinden gelen mahalle adı aranır
    $sonuc = satir_getir("SELECT id, ilce, ad FROM mahalleler WHERE ad = ?", [$ad]);

    // Listede yoksa merkezi en yakın olan mahalle seçilir
    if (!$sonuc) {
        $en_yakin = null;
        foreach (satirlar_getir("SELECT id, ilce, ad, enlem, boylam FROM mahalleler") as $m) {
            $mesafe = mesafe_metre($enlem, $boylam, $m['enlem'], $m['boylam']);
            if ($en_yakin === null || $mesafe < $en_yakin) {
                $en_yakin = $mesafe;
                $sonuc = ['id' => $m['id'], 'ilce' => $m['ilce'], 'ad' => $m['ad']];
            }
        }
    }
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode($sonuc, JSON_UNESCAPED_UNICODE);
