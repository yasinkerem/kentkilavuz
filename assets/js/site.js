// Silme / iptal gibi işlemlerden önce onay sor
document.querySelectorAll('form[data-onay]').forEach(function (form) {
    form.addEventListener('submit', function (olay) {
        if (!confirm(form.dataset.onay)) {
            olay.preventDefault();
        }
    });
});

// Fotoğraf seçilince önizleme göster
var fotoAlani = document.getElementById('foto');
if (fotoAlani) {
    fotoAlani.addEventListener('change', function () {
        var onizleme = document.getElementById('foto-onizleme');
        var dosya = fotoAlani.files[0];
        if (!dosya || !onizleme) return;

        if (dosya.size > 2 * 1024 * 1024) {
            alert('Fotoğraf en fazla 2 MB olabilir.');
            fotoAlani.value = '';
            return;
        }
        var okuyucu = new FileReader();
        okuyucu.onload = function (e) {
            onizleme.src = e.target.result;
            onizleme.hidden = false;
        };
        okuyucu.readAsDataURL(dosya);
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
