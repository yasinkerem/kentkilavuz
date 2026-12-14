<?php
// Raporlar sayfasındaki üç grafik (Chart.js). Veriler raporla aynı filtrelerle PHP'de hazırlanır.

// 1) Kategoriye göre dağılım (pasta)
$kategori_verisi = satirlar_getir(
    "SELECT k.ad, k.renk, COUNT(*) AS sayi" . $from . $where . " GROUP BY k.id ORDER BY sayi DESC",
    $parametreler
);
$kategori_adlari = [];
$kategori_sayilari = [];
$kategori_renkleri = [];
foreach ($kategori_verisi as $k) {
    $kategori_adlari[] = $k['ad'];
    $kategori_sayilari[] = (int) $k['sayi'];
    $kategori_renkleri[] = $k['renk'];
}

// 2) Tekrar eden sorunlar: aynı mahallede aynı kategoriden en az 2 ihbar (iptaller sayılmaz)
$tekrar_verisi = satirlar_getir(
    "SELECT m.ad AS mahalle, k.ad AS kategori, COUNT(*) AS sayi" . $from . $ek_kosul . "i.durum NOT IN ('İptal', 'Onay Bekliyor')
     GROUP BY m.id, k.id HAVING COUNT(*) >= 2 ORDER BY sayi DESC LIMIT 8",
    $parametreler
);
$tekrar_etiketleri = [];
$tekrar_sayilari = [];
foreach ($tekrar_verisi as $t) {
    $tekrar_etiketleri[] = [$t['mahalle'], $t['kategori']];
    $tekrar_sayilari[] = (int) $t['sayi'];
}
if (count($tekrar_verisi) > 0) {
    $ilk = $tekrar_verisi[0];
    $tekrar_sonuc = $ilk['mahalle'] . ' mahallesinde "' . $ilk['kategori'] . '" sorunu ' . $ilk['sayi']
        . ' kez tekrarlandı. Tek tek onarım yerine bu bölgede kalıcı çözüm (altyapı yenileme) planlanmalı.';
} else {
    $tekrar_sonuc = 'Seçilen filtrelerde tekrar eden sorun bulunmadı.';
}

// 3) Kategoriye göre ortalama çözüm süresi (saat). Hedef süreyi aşan kategori kırmızı olur.
$hedef_saat = 48;
$sure_verisi = satirlar_getir(
    "SELECT k.ad, AVG(TIMESTAMPDIFF(HOUR, i.olusturma_tarihi, i.cozum_tarihi)) AS saat" . $from . $ek_kosul . "i.durum = 'Çözüldü' AND i.cozum_tarihi IS NOT NULL
     GROUP BY k.id ORDER BY saat DESC",
    $parametreler
);
$sure_etiketleri = [];
$sure_saatleri = [];
$sure_renkleri = [];
foreach ($sure_verisi as $s) {
    $sure_etiketleri[] = $s['ad'];
    $sure_saatleri[] = round($s['saat']);
    if ($s['saat'] > $hedef_saat) {
        $sure_renkleri[] = '#dc2626';
    } else {
        $sure_renkleri[] = '#16a34a';
    }
}
if (count($sure_verisi) == 0) {
    $sure_sonuc = 'Seçilen filtrelerde çözülmüş ihbar yok.';
} elseif ($sure_verisi[0]['saat'] > $hedef_saat) {
    $sure_sonuc = 'En yavaş çözülen kategori "' . $sure_verisi[0]['ad'] . '" (ortalama ' . round($sure_verisi[0]['saat'])
        . ' saat), hedef olan ' . $hedef_saat . ' saati aşıyor. Bu kategoride ekip ya da malzeme artırılmalı.';
} else {
    $sure_sonuc = 'Tüm kategoriler ' . $hedef_saat . ' saatlik hedef süre içinde çözülüyor.';
}

$grafik_verisi = [
    'kategori' => ['etiketler' => $kategori_adlari, 'sayilar' => $kategori_sayilari, 'renkler' => $kategori_renkleri],
    'tekrar' => ['etiketler' => $tekrar_etiketleri, 'sayilar' => $tekrar_sayilari],
    'sure' => ['etiketler' => $sure_etiketleri, 'saatler' => $sure_saatleri, 'renkler' => $sure_renkleri, 'hedef' => $hedef_saat],
];
?>
<div class="izgara izgara-3 bosluk-alt grafikler">
    <div class="kart">
        <h3>Kategori dağılımı</h3>
        <canvas id="grafik-kategori" height="220"></canvas>
    </div>
    <div class="kart">
        <h3>Tekrar eden sorunlar</h3>
        <canvas id="grafik-tekrar" height="320"></canvas>
        <div class="uyari uyari-bilgi" style="margin:14px 0 0"><strong>Sonuç:</strong> <?= e($tekrar_sonuc) ?></div>
    </div>
    <div class="kart">
        <h3>Ortalama çözüm süresi (saat)</h3>
        <canvas id="grafik-sure" height="220"></canvas>
        <div class="uyari uyari-bilgi" style="margin:14px 0 0"><strong>Sonuç:</strong> <?= e($sure_sonuc) ?></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    var grafikVerisi = <?= json_encode($grafik_verisi, JSON_UNESCAPED_UNICODE) ?>;

    // Koyu temada yazı ve çizgi renkleri açılır
    if (document.documentElement.dataset.tema == 'koyu') {
        Chart.defaults.color = '#cbd5e1';
        Chart.defaults.borderColor = '#334155';
    }

    new Chart(document.getElementById('grafik-kategori'), {
        type: 'pie',
        data: {
            labels: grafikVerisi.kategori.etiketler,
            datasets: [{ data: grafikVerisi.kategori.sayilar, backgroundColor: grafikVerisi.kategori.renkler }]
        },
        options: { plugins: { legend: { position: 'bottom' } } }
    });

    // Tekrar eden sorunlar (yatay çubuk)
    new Chart(document.getElementById('grafik-tekrar'), {
        type: 'bar',
        data: {
            labels: grafikVerisi.tekrar.etiketler,
            datasets: [{ label: 'İhbar sayısı', data: grafikVerisi.tekrar.sayilar, backgroundColor: '#d97706', borderRadius: 4 }]
        },
        options: {
            indexAxis: 'y',
            scales: { x: { beginAtZero: true, ticks: { precision: 0 } }, y: { ticks: { autoSkip: false } } },
            plugins: { legend: { display: false } }
        }
    });

    // Ortalama çözüm süresi (çubuk). Hedef süreyi aşan kırmızı.
    new Chart(document.getElementById('grafik-sure'), {
        type: 'bar',
        data: {
            labels: grafikVerisi.sure.etiketler,
            datasets: [{ label: 'Ortalama saat', data: grafikVerisi.sure.saatler, backgroundColor: grafikVerisi.sure.renkler, borderRadius: 4 }]
        },
        options: {
            indexAxis: 'y',
            scales: { x: { beginAtZero: true, title: { display: true, text: 'Hedef: ' + grafikVerisi.sure.hedef + ' saat' } } },
            plugins: { legend: { display: false } }
        }
    });
</script>
