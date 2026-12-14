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

// Fotoğraflar seçilince önizleme göster (en fazla 5 fotoğraf, her biri 2 MB)
var fotoAlani = document.getElementById('foto');
if (fotoAlani) {
    fotoAlani.addEventListener('change', function () {
        var liste = document.getElementById('foto-onizleme-listesi');
        var azami = parseInt(fotoAlani.getAttribute('data-azami') || '5', 10);
        if (liste) liste.innerHTML = '';
        if (fotoAlani.files.length > azami) {
            alert('En fazla ' + azami + ' fotoğraf ekleyebilirsiniz.');
            fotoAlani.value = '';
            return;
        }
        Array.prototype.forEach.call(fotoAlani.files, function (dosya) {
            if (dosya.size > 2 * 1024 * 1024) {
                alert(dosya.name + ' 2 MB sınırını aşıyor.');
                fotoAlani.value = '';
                if (liste) liste.innerHTML = '';
                return;
            }
            if (!liste) return;
            var okuyucu = new FileReader();
            okuyucu.onload = function (e) {
                var img = document.createElement('img');
                img.src = e.target.result;
                img.alt = 'Önizleme';
                liste.appendChild(img);
            };
            okuyucu.readAsDataURL(dosya);
        });
    });
}

// İlçe seçilince o ilçenin mahallelerini sunucudan (JSON) getir
var ilceSecimi = document.getElementById('ilce');
var mahalleSecimi = document.getElementById('mahalle_id');
if (ilceSecimi && mahalleSecimi) {
    ilceSecimi.addEventListener('change', function () {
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
            });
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
