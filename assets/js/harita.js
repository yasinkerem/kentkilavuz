// Leaflet ile harita işlemleri (ihbar formu ve ihbar haritası)
var MANISA_MERKEZ = [38.6191, 27.4289];

function altlikEkle(harita) {
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(harita);
}

// Manisa sınırları (sunucudaki manisa_icinde_mi ile aynı değerler)
function manisaIcindeMi(enlem, boylam) {
    return enlem >= 38.30 && enlem <= 38.90 && boylam >= 27.10 && boylam <= 27.80;
}

// ---------- İhbar formu: haritadan konum seçme ----------
if (document.getElementById('konum-secici')) {
    var enlemKutusu = document.getElementById('enlem');
    var boylamKutusu = document.getElementById('boylam');
    var konumBilgi = document.getElementById('konum-bilgi');
    var secimHaritasi = L.map('konum-secici').setView(MANISA_MERKEZ, 12);
    var isaret = null;
    altlikEkle(secimHaritasi);

    function isaretKoy(enlem, boylam) {
        if (isaret) {
            isaret.setLatLng([enlem, boylam]);
        } else {
            isaret = L.marker([enlem, boylam]).addTo(secimHaritasi);
        }
        enlemKutusu.value = enlem.toFixed(6);
        boylamKutusu.value = boylam.toFixed(6);

        if (manisaIcindeMi(enlem, boylam)) {
            konumBilgi.textContent = 'Seçilen konum: ' + enlemKutusu.value + ', ' + boylamKutusu.value;
            konumBilgi.style.color = '#15803d';
        } else {
            konumBilgi.textContent = 'Seçilen konum Manisa sınırları dışında, ihbar kaydedilmez.';
            konumBilgi.style.color = '#b91c1c';
        }
    }

    // Düzenlemede ya da hatalı form dönüşünde önceki konumu göster
    if (enlemKutusu.value != '' && boylamKutusu.value != '') {
        isaretKoy(parseFloat(enlemKutusu.value), parseFloat(boylamKutusu.value));
        secimHaritasi.setView([parseFloat(enlemKutusu.value), parseFloat(boylamKutusu.value)], 16);
    }

    secimHaritasi.on('click', function (olay) {
        isaretKoy(olay.latlng.lat, olay.latlng.lng);
    });

    // Mahalle seçilince harita o mahalleye yaklaşır
    var mahalleListesi = document.getElementById('mahalle_id');
    if (mahalleListesi) {
        mahalleListesi.addEventListener('change', function () {
            var secenek = mahalleListesi.options[mahalleListesi.selectedIndex];
            if (secenek && secenek.dataset.enlem) {
                secimHaritasi.setView([parseFloat(secenek.dataset.enlem), parseFloat(secenek.dataset.boylam)], 15);
            }
        });
    }
}

// ---------- İhbar haritası: tüm ihbarları göster ----------
if (document.getElementById('ihbar-haritasi')) {
    var ihbarHaritasi = L.map('ihbar-haritasi').setView(MANISA_MERKEZ, 12);
    altlikEkle(ihbarHaritasi);

    var noktalar = [];
    haritaIhbarlari.forEach(function (ihbar) {
        var isaretci = L.circleMarker([ihbar.enlem, ihbar.boylam], {
            radius: 10,
            color: '#ffffff',
            weight: 2,
            fillColor: ihbar.renk,
            fillOpacity: 0.95
        }).addTo(ihbarHaritasi);

        // Metinler PHP tarafında e() ile kaçırıldı
        var icerik = '<small>' + ihbar.takip_no + ' · ' + ihbar.kategori + '</small>'
            + '<strong class="harita-baslik">' + ihbar.baslik + '</strong>'
            + ihbar.durum_etiketi + ' ' + ihbar.oncelik_etiketi;
        if (ihbar.link) {
            icerik += '<a href="' + ihbar.link + '" class="harita-link">Detayı görüntüle &rarr;</a>';
        }
        isaretci.bindPopup(icerik);
        noktalar.push([ihbar.enlem, ihbar.boylam]);
    });

    // Tüm işaretler ekrana sığsın
    if (noktalar.length > 0) {
        ihbarHaritasi.fitBounds(noktalar, { padding: [40, 40], maxZoom: 15 });
    }
}
