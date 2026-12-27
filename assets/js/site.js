// Silme / iptal gibi işlemlerden önce onay sor (düğmedeki data-onay da desteklenir)
document.querySelectorAll('button[data-onay]').forEach(function (dugme) {
    dugme.addEventListener('click', function (olay) {
        if (!confirm(dugme.dataset.onay)) {
            olay.preventDefault();
        }
    });
});
document.querySelectorAll('form[data-onay]').forEach(function (form) {
    form.addEventListener('submit', function (olay) {
        if (!confirm(form.dataset.onay)) {
            olay.preventDefault();
        }
    });
});

// Telefon fotoğrafları 2 MB sınırını aştığı için göndermeden önce tarayıcıda küçültülür.
// Yeniden çizilen fotoğrafta çekim konumu gibi gizli bilgiler de kalmaz.
function fotoKucult(dosya, bitince) {
    var resim = new Image();
    var adres = URL.createObjectURL(dosya);

    resim.onload = function () {
        var oran = Math.min(1, 1600 / Math.max(resim.width, resim.height));
        var tuval = document.createElement('canvas');
        tuval.width = Math.round(resim.width * oran);
        tuval.height = Math.round(resim.height * oran);

        var cizim = tuval.getContext('2d');
        cizim.fillStyle = '#ffffff';
        cizim.fillRect(0, 0, tuval.width, tuval.height);
        cizim.drawImage(resim, 0, 0, tuval.width, tuval.height);
        URL.revokeObjectURL(adres);

        tuval.toBlob(function (veri) {
            bitince(new File([veri], 'foto.jpg', { type: 'image/jpeg' }));
        }, 'image/jpeg', 0.8);
    };
    resim.onerror = function () {
        URL.revokeObjectURL(adres);
        alert(dosya.name + ' açılamadı. JPG, PNG veya WEBP bir fotoğraf seçin.');
        bitince(null);
    };
    resim.src = adres;
}

// Dosya kutusunun içindekileri verilen fotoğraflarla değiştirir
function dosyaKutusunaKoy(kutu, dosyalar) {
    var tasiyici = new DataTransfer();
    dosyalar.forEach(function (dosya) { tasiyici.items.add(dosya); });
    kutu.files = tasiyici.files;
}

// İhbar formu: kamerayla çekilen ve galeriden seçilen fotoğraflar tek listede toplanır
var fotoAlani = document.getElementById('foto');
if (fotoAlani) {
    var kameraAlani = document.getElementById('foto-kamera');
    var fotoListesi = document.getElementById('foto-onizleme-listesi');
    var fotoTemizle = document.getElementById('foto-temizle');
    var fotoGonder = fotoAlani.form.querySelector('button[type=submit]');
    var azamiFoto = parseInt(fotoAlani.dataset.azami, 10);
    var secilenFotolar = [];
    var bekleyenFoto = 0;

    function fotolariGoster() {
        dosyaKutusunaKoy(fotoAlani, secilenFotolar);
        fotoListesi.innerHTML = '';
        secilenFotolar.forEach(function (dosya) {
            var img = document.createElement('img');
            img.src = URL.createObjectURL(dosya);
            img.alt = 'Önizleme';
            fotoListesi.appendChild(img);
        });
        fotoTemizle.hidden = secilenFotolar.length == 0;
        fotoGonder.disabled = bekleyenFoto > 0;
    }

    function fotolariEkle(dosyalar) {
        if (secilenFotolar.length + bekleyenFoto + dosyalar.length > azamiFoto) {
            alert('En fazla ' + azamiFoto + ' fotoğraf ekleyebilirsiniz.');
            fotolariGoster();
            return;
        }
        bekleyenFoto += dosyalar.length;
        fotoGonder.disabled = bekleyenFoto > 0;
        dosyalar.forEach(function (dosya) {
            fotoKucult(dosya, function (kucuk) {
                bekleyenFoto--;
                if (kucuk) {
                    secilenFotolar.push(kucuk);
                }
                fotolariGoster();
            });
        });
        if (dosyalar.length == 0) {
            fotolariGoster();
        }
    }

    fotoAlani.addEventListener('change', function () {
        fotolariEkle(Array.from(fotoAlani.files));
    });
    kameraAlani.addEventListener('change', function () {
        fotolariEkle(Array.from(kameraAlani.files));
        kameraAlani.value = '';
    });
    fotoTemizle.addEventListener('click', function () {
        secilenFotolar = [];
        fotolariGoster();
    });
}

// Saha ekibinin kanıt fotoğrafı da küçültülür
document.querySelectorAll('input[name=kanit_foto]').forEach(function (kutu) {
    var dugme = kutu.form.querySelector('button[type=submit]');
    kutu.addEventListener('change', function () {
        if (kutu.files.length == 0) return;
        dugme.disabled = true;
        fotoKucult(kutu.files[0], function (kucuk) {
            dosyaKutusunaKoy(kutu, kucuk ? [kucuk] : []);
            dugme.disabled = false;
        });
    });
});

// Telefonda tablolar kart gibi görünür. Her hücrenin önüne sütun başlığı yazılabilsin diye başlıklar hücrelere eklenir.
document.querySelectorAll('.tablo').forEach(function (tablo) {
    var basliklar = tablo.querySelectorAll('th');
    tablo.querySelectorAll('tr').forEach(function (satir) {
        satir.querySelectorAll('td').forEach(function (hucre, sira) {
            if (basliklar[sira] && basliklar[sira].textContent != '' && hucre.colSpan == 1) {
                hucre.dataset.baslik = basliklar[sira].textContent;
            }
        });
    });
});

// İlçe seçilince o ilçenin mahallelerini sunucudan (JSON) getir
var ilceSecimi = document.getElementById('ilce');
var mahalleSecimi = document.getElementById('mahalle_id');
// secilecekId verilirse liste gelince o mahalle seçili olur (haritadan konum seçilince kullanılır)
function mahalleleriGetir(secilecekId) {
    mahalleSecimi.innerHTML = '<option value="">Yükleniyor...</option>';
    fetch('api/mahalleler.php?ilce=' + encodeURIComponent(ilceSecimi.value))
        .then(function (cevap) { return cevap.json(); })
        .then(function (mahalleler) {
            mahalleSecimi.innerHTML = '<option value="">' + (mahalleler.length ? 'Seçiniz' : 'Önce ilçe seçin') + '</option>';
            mahalleler.forEach(function (m) {
                var secenek = document.createElement('option');
                secenek.value = m.id;
                secenek.textContent = m.ad;
                secenek.dataset.enlem = m.enlem;
                secenek.dataset.boylam = m.boylam;
                mahalleSecimi.appendChild(secenek);
            });
            if (secilecekId) {
                mahalleSecimi.value = secilecekId;
            }
        });
}
if (ilceSecimi && mahalleSecimi) {
    ilceSecimi.addEventListener('change', function () {
        mahalleleriGetir();
    });
}

// Acil durum: yeni uyarıda Web Audio ile üç kısa bip sesi
function acilSesiCal() {
    var Ses = window.AudioContext || window.webkitAudioContext;
    if (!Ses) return;
    var baglam = new Ses();
    for (var i = 0; i < 3; i++) {
        var osilator = baglam.createOscillator();
        osilator.type = 'square';
        osilator.frequency.value = 880;
        osilator.connect(baglam.destination);
        osilator.start(baglam.currentTime + i * 0.4);
        osilator.stop(baglam.currentTime + i * 0.4 + 0.25);
    }
}
if (document.getElementById('acil-pano')) {
    acilSesiCal();
    document.getElementById('ses-cal').addEventListener('click', acilSesiCal);
}

// Karakter sayacı (data-sayac="en_az" verilen textarea'lar için)
document.querySelectorAll('textarea[data-sayac]').forEach(function (alan) {
    var bilgi = document.createElement('small');
    alan.after(bilgi);
    function guncelle() {
        var enAz = parseInt(alan.dataset.sayac, 10);
        bilgi.textContent = alan.value.length + ' karakter (en az ' + enAz + ')';
        bilgi.style.color = alan.value.length < enAz ? '#b91c1c' : '#15803d';
    }
    alan.addEventListener('input', guncelle);
    guncelle();
});
