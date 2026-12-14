<?php
// ---------- Destek ve yorumlar ----------
// Ekrandaki kutular includes/destek_kutusu.php ve includes/yorumlar.php dosyalarındadır.

define('DESTEK_PUANI', 15);

// Diğer vatandaşlar iptal edilmemiş ihbarı bildiren gizli olarak görebilir
function ihbar_sayfasini_gorebilir_mi($ihbar, $kullanici)
{
    if (ihbari_gorebilir_mi($ihbar, $kullanici)) {
        return true;
    }
    return $kullanici['rol'] == 'vatandas' && !in_array($ihbar['durum'], ['İptal', 'Onay Bekliyor']);
}

// Destek verilemiyorsa nedenini döndürür, verilebiliyorsa boş metin döndürür
function destek_engeli($ihbar, $kullanici)
{
    if ($kullanici['rol'] != 'vatandas') {
        return 'Destek yalnızca vatandaşlar tarafından verilebilir.';
    }
    if ($ihbar['kullanici_id'] == $kullanici['id']) {
        return 'Kendi ihbarınıza destek veremezsiniz.';
    }
    if (in_array($ihbar['durum'], ['Çözüldü', 'İptal'])) {
        return 'Kapanmış bir ihbara destek verilemez.';
    }
    if (deger_getir("SELECT COUNT(*) FROM destekler WHERE ihbar_id = ? AND kullanici_id = ?", [$ihbar['id'], $kullanici['id']])) {
        return 'Bu ihbara zaten destek verdiniz.';
    }
    if (deger_getir("SELECT COUNT(*) FROM destekler WHERE kullanici_id = ? AND DATE(tarih) = CURDATE()", [$kullanici['id']])) {
        return 'Günde en fazla 1 destek verebilirsiniz. Yarın tekrar deneyin.';
    }
    return '';
}

// Yorumu yazan vatandaşsa ve bakan kişi personel değilse adı gizlenir
function yorum_yazari($yorum, $kullanici)
{
    if ($yorum['rol'] != 'vatandas' || $kullanici['rol'] != 'vatandas') {
        return $yorum['ad_soyad'];
    }
    if ($yorum['kullanici_id'] == $kullanici['id']) {
        return $yorum['ad_soyad'] . ' (siz)';
    }
    return maskele($yorum['ad_soyad']);
}
