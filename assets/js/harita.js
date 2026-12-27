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
    return enlem >= 38.50 && enlem <= 38.80 && boylam >= 27.25 && boylam <= 27.60;
}

// ---------- İhbar formu: haritadan konum seçme ----------
if (document.getElementById('konum-secici')) {
    var enlemKutusu = document.getElementById('enlem');
    var boylamKutusu = document.getElementById('boylam');
    var konumBilgi = document.getElementById('konum-bilgi');
    var secimHaritasi = L.map('konum-secici').setView(MANISA_MERKEZ, 12);
    var isaret = null;
    altlikEkle(secimHaritasi);

    // İğneyi koyar. Konum Manisa dışındaysa seçmez ve false döndürür.
    function isaretKoy(enlem, boylam) {
        if (!manisaIcindeMi(enlem, boylam)) {
            konumBilgi.textContent = 'Bu konum Manisa merkez dışında olduğu için seçilmedi. Haritadan Manisa içinde bir yere dokunun.';
            konumBilgi.style.color = '#b91c1c';
            return false;
        }
        if (isaret) {
            isaret.setLatLng([enlem, boylam]);
        } else {
            isaret = L.marker([enlem, boylam]).addTo(secimHaritasi);
        }
        enlemKutusu.value = enlem.toFixed(6);
        boylamKutusu.value = boylam.toFixed(6);
        konumBilgi.textContent = 'Seçilen konum: ' + enlemKutusu.value + ', ' + boylamKutusu.value;
        konumBilgi.style.color = '#15803d';
        return true;
    }

    // Seçilen noktanın ilçe, mahalle ve sokağını forma yazar. Kullanıcı isterse değiştirebilir.
    var adresKutusu = document.getElementById('adres');
    var sonOtomatikAdres = '';
    var adresSirasi = 0;
    var adresBekleme = null;

    // Adres servisi saniyede en fazla bir istek kabul eder. Art arda dokunulursa yalnızca sonuncusu sorulur.
    function adresiDoldur(enlem, boylam) {
        adresSirasi++;
        clearTimeout(adresBekleme);
        adresBekleme = setTimeout(function () {
            adresiSor(enlem, boylam, adresSirasi);
        }, 1000);
    }

    function adresiSor(enlem, boylam, sira) {
        var sokak = '';
        var mahalle = '';

        // Sokak ve mahalle adı OpenStreetMap'in ücretsiz adres servisinden gelir
        fetch('https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=18&accept-language=tr&lat=' + enlem + '&lon=' + boylam)
            .then(function (cevap) { return cevap.json(); })
            .then(function (bilgi) {
                var adres = bilgi.address || {};
                sokak = adres.road || '';
                mahalle = adres.suburb || adres.neighbourhood || adres.village || '';
            })
            .catch(function () { /* Servis cevap vermezse yalnızca en yakın mahalle seçilir */ })
            .then(function () {
                var ad = mahalle.replace(' Mahallesi', '');
                return fetch('api/konum.php?enlem=' + enlem + '&boylam=' + boylam + '&ad=' + encodeURIComponent(ad));
            })
            .then(function (cevap) { return cevap.json(); })
            .then(function (sonuc) {
                // Bu sırada başka bir yer seçildiyse eski cevap kullanılmaz
                if (!sonuc || sira != adresSirasi) return;

                document.getElementById('ilce').value = sonuc.ilce;
                mahalleleriGetir(sonuc.id);

                // Sistemde olmayan mahallenin adı kaybolmasın diye adrese yazılır
                var listedeVar = mahalle == '' || mahalle == sonuc.ad + ' Mahallesi';
                var yeniAdres = sokak;
                if (!listedeVar) {
                    yeniAdres = sokak ? mahalle + ', ' + sokak : mahalle;
                    konumBilgi.textContent += '. ' + mahalle + ' listede yok, en yakın mahalle seçildi.';
                }

                // Kullanıcının kendi yazdığı adresin üzerine yazılmaz
                if (yeniAdres && (adresKutusu.value == '' || adresKutusu.value == sonOtomatikAdres)) {
                    adresKutusu.value = yeniAdres;
                    sonOtomatikAdres = yeniAdres;
                }
            })
            .catch(function () { /* Doldurulamazsa kullanıcı elle seçer */ });
    }

    // Düzenlemede ya da hatalı form dönüşünde önceki konumu göster
    if (enlemKutusu.value != '' && boylamKutusu.value != '') {
        isaretKoy(parseFloat(enlemKutusu.value), parseFloat(boylamKutusu.value));
        secimHaritasi.setView([parseFloat(enlemKutusu.value), parseFloat(boylamKutusu.value)], 16);
    }

    secimHaritasi.on('click', function (olay) {
        if (isaretKoy(olay.latlng.lat, olay.latlng.lng)) {
            adresiDoldur(olay.latlng.lat, olay.latlng.lng);
        }
    });

    // "Konumumu kullan": telefonun konumunu alır, iğneyi oraya koyar.
    // İzin verilmezse haritaya dokunarak seçme yine çalışır.
    var konumDugmesi = document.getElementById('konum-bul');

    function konumHatasi(metin) {
        konumBilgi.textContent = metin + ' Haritaya dokunarak da seçebilirsiniz.';
        konumBilgi.style.color = '#b91c1c';
        konumDugmesi.disabled = false;
    }

    konumDugmesi.addEventListener('click', function () {
        if (!navigator.geolocation) {
            konumHatasi('Tarayıcınız konum özelliğini desteklemiyor.');
            return;
        }
        konumDugmesi.disabled = true;
        konumBilgi.textContent = 'Konumunuz alınıyor...';
        konumBilgi.style.color = '';

        navigator.geolocation.getCurrentPosition(function (sonuc) {
            konumDugmesi.disabled = false;
            if (isaretKoy(sonuc.coords.latitude, sonuc.coords.longitude)) {
                secimHaritasi.setView([sonuc.coords.latitude, sonuc.coords.longitude], 17);
                adresiDoldur(sonuc.coords.latitude, sonuc.coords.longitude);
            }
        }, function (hata) {
            if (hata.code == 1) {
                konumHatasi('Konum izni kapalı. Telefonun ayarlarından tarayıcıya konum izni verip sayfayı yenileyin.');
            } else {
                konumHatasi('Konumunuz bulunamadı. Telefonun konum özelliği açık mı?');
            }
        }, { enableHighAccuracy: true, timeout: 15000 });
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
