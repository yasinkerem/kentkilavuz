<?php
require_once 'includes/baslangic.php';

yetki_kontrol(['admin']);

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    yonlendir('kategoriler.php');
}

$kategori = satir_getir("SELECT id, ad FROM kategoriler WHERE id = ?", [(int) ($_POST['id'] ?? 0)]);

if (!$kategori) {
    mesaj_ekle('hata', 'Kategori bulunamadı.');
    yonlendir('kategoriler.php');
}

$acik = deger_getir(
    "SELECT COUNT(*) FROM ihbarlar WHERE kategori_id = ? AND durum IN ('Bekliyor', 'Ekip Yolda', 'Çalışılıyor', 'Çözüm Onayı Bekliyor')",
    [$kategori['id']]
);

// İş kuralı 5: açık ihbarı olan kategori silinemez, pasife alınır
if ($acik > 0) {
    sorgu("UPDATE kategoriler SET aktif = 0 WHERE id = ?", [$kategori['id']]);
    mesaj_ekle('bilgi', '"' . $kategori['ad'] . '" kategorisinde ' . $acik . ' açık ihbar olduğu için silinmedi, pasife alındı.');
    yonlendir('kategoriler.php');
}

try {
    sorgu("DELETE FROM kategoriler WHERE id = ?", [$kategori['id']]);
    mesaj_ekle('basari', '"' . $kategori['ad'] . '" kategorisi silindi.');
} catch (mysqli_sql_exception $hata) {
    // 1451: kapanmış ihbarlar veya ekipler bu kategoriye bağlı
    if ($hata->getCode() == 1451) {
        sorgu("UPDATE kategoriler SET aktif = 0 WHERE id = ?", [$kategori['id']]);
        mesaj_ekle('bilgi', '"' . $kategori['ad'] . '" kategorisine bağlı geçmiş kayıtlar olduğu için silinmedi, pasife alındı.');
    } else {
        mesaj_ekle('hata', 'Kategori silinirken bir hata oluştu.');
    }
}

yonlendir('kategoriler.php');
