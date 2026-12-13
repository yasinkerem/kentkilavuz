<?php
require_once 'includes/baslangic.php';

yetki_kontrol(['admin']);

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    yonlendir('ekipler.php');
}

$ekip = satir_getir("SELECT id, ekip_kodu FROM ekipler WHERE id = ?", [(int) ($_POST['id'] ?? 0)]);

if (!$ekip) {
    mesaj_ekle('hata', 'Ekip bulunamadı.');
} else {
    try {
        sorgu("DELETE FROM ekipler WHERE id = ?", [$ekip['id']]);
        mesaj_ekle('basari', $ekip['ekip_kodu'] . ' ekibi silindi.');
    } catch (mysqli_sql_exception $hata) {
        // 1451: ekibin sevk kayıtları var, geçmiş kaybolmasın diye silinmez
        if ($hata->getCode() == 1451) {
            mesaj_ekle('hata', $ekip['ekip_kodu'] . ' ekibinin geçmiş işleri olduğu için silinemez. Kullanılmayacaksa durumunu "Bakımda" yapın.');
        } else {
            mesaj_ekle('hata', 'Ekip silinirken bir hata oluştu.');
        }
    }
}

yonlendir('ekipler.php');
