<?php
require_once __DIR__ . '/../includes/baslangic.php';

// Seçilen ilçenin mahallelerini JSON olarak döndürür: api/mahalleler.php?ilce=Yunusemre
$ilce = trim($_GET['ilce'] ?? '');

$mahalleler = satirlar_getir(
    "SELECT id, ad, enlem, boylam FROM mahalleler WHERE ilce = ? ORDER BY ad",
    [$ilce]
);

header('Content-Type: application/json; charset=utf-8');
echo json_encode($mahalleler, JSON_UNESCAPED_UNICODE);
