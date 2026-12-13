<?php
require_once 'includes/baslangic.php';

yetki_kontrol(['admin', 'operator']);

// raporlar.php ile aynı filtreler
require 'includes/rapor_filtreleri.php';

$satirlar = satirlar_getir(
    "SELECT i.takip_no, i.baslik, k.ad AS kategori, m.ilce, m.ad AS mahalle, i.oncelik, i.durum,
            i.olusturma_tarihi, i.cozum_tarihi,
            TIMESTAMPDIFF(HOUR, i.olusturma_tarihi, i.cozum_tarihi) AS sure,
            (SELECT COUNT(*) FROM destekler d WHERE d.ihbar_id = i.id) AS destek"
    . $from . $where . " ORDER BY i.olusturma_tarihi DESC",
    $parametreler
);

// Tarayıcıya "bu bir dosya, indir" diyoruz
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="kentkilavuz_rapor_' . date('Ymd_His') . '.csv"');

$cikti = fopen('php://output', 'w');

// UTF-8 BOM: Excel Türkçe karakterleri doğru göstersin diye
fwrite($cikti, "\xEF\xBB\xBF");

// Türkçe Excel'de sütun ayırıcı noktalı virgül
fputcsv($cikti, ['Takip No', 'Başlık', 'Kategori', 'İlçe', 'Mahalle', 'Öncelik', 'Durum', 'Açılış', 'Çözüm', 'Süre (saat)', 'Destek'], ';', '"', '');
foreach ($satirlar as $s) {
    fputcsv($cikti, [
        $s['takip_no'], $s['baslik'], $s['kategori'], $s['ilce'], $s['mahalle'], $s['oncelik'], $s['durum'],
        date('d.m.Y H:i', strtotime($s['olusturma_tarihi'])),
        $s['cozum_tarihi'] ? date('d.m.Y H:i', strtotime($s['cozum_tarihi'])) : '',
        $s['sure'] ?? '',
        $s['destek'],
    ], ';', '"', '');
}
fclose($cikti);
