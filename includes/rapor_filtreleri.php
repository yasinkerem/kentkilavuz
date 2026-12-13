<?php
// raporlar.php, rapor_csv.php ve grafikler aynı filtreleri kullanır.
// Bu dosya GET değerlerinden $where ve $parametreler değişkenlerini hazırlar.

$durumlar = ['Onay Bekliyor', 'Bekliyor', 'Ekip Yolda', 'Çalışılıyor', 'Çözüm Onayı Bekliyor', 'Çözüldü', 'İptal'];

$filtre = [
    'baslangic' => $_GET['baslangic'] ?? '',
    'bitis' => $_GET['bitis'] ?? '',
    'ilce' => $_GET['ilce'] ?? '',
    'mahalle_id' => $_GET['mahalle_id'] ?? '',
    'kategori_id' => $_GET['kategori_id'] ?? '',
    'durum' => $_GET['durum'] ?? '',
    'ekip_id' => $_GET['ekip_id'] ?? '',
];

$kosullar = [];
$parametreler = [];
$uyari = '';
$tarih_deseni = '/^\d{4}-\d{2}-\d{2}$/';
if (!preg_match($tarih_deseni, $filtre['baslangic'])) $filtre['baslangic'] = '';
if (!preg_match($tarih_deseni, $filtre['bitis'])) $filtre['bitis'] = '';

if ($filtre['baslangic'] != '' && $filtre['bitis'] != '' && $filtre['baslangic'] > $filtre['bitis']) {
    $uyari = 'Başlangıç tarihi bitiş tarihinden sonra olamaz, tarih filtresi uygulanmadı.';
    $filtre['baslangic'] = '';
    $filtre['bitis'] = '';
}
if ($filtre['baslangic'] != '') {
    $kosullar[] = 'DATE(i.olusturma_tarihi) >= ?';
    $parametreler[] = $filtre['baslangic'];
}
if ($filtre['bitis'] != '') {
    $kosullar[] = 'DATE(i.olusturma_tarihi) <= ?';
    $parametreler[] = $filtre['bitis'];
}
if ($filtre['ilce'] != '') {
    $kosullar[] = 'm.ilce = ?';
    $parametreler[] = $filtre['ilce'];
}
if ($filtre['mahalle_id'] != '') {
    $kosullar[] = 'i.mahalle_id = ?';
    $parametreler[] = (int) $filtre['mahalle_id'];
}
if ($filtre['kategori_id'] != '') {
    $kosullar[] = 'i.kategori_id = ?';
    $parametreler[] = (int) $filtre['kategori_id'];
}
if (in_array($filtre['durum'], $durumlar)) {
    $kosullar[] = 'i.durum = ?';
    $parametreler[] = $filtre['durum'];
}
if ($filtre['ekip_id'] != '') {
    $kosullar[] = 'i.id IN (SELECT ihbar_id FROM sevkler WHERE ekip_id = ?)';
    $parametreler[] = (int) $filtre['ekip_id'];
}

$where = count($kosullar) > 0 ? ' WHERE ' . implode(' AND ', $kosullar) : '';
$from = " FROM ihbarlar i
          JOIN kategoriler k ON k.id = i.kategori_id
          JOIN mahalleler m ON m.id = i.mahalle_id";
