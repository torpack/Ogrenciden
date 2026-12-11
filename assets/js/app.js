// Tarayıcıya özgü bilgiler localStorage'da tutulur (teknik gereksinim).

// İlan detayı: küçük görsele tıklayınca ana görseli değiştir
(function () {
    const ana = document.getElementById('galeri-ana');
    if (!ana) return;
    document.querySelectorAll('.galeri-kucuk').forEach(function (btn) {
        btn.addEventListener('click', function () {
            ana.src = btn.dataset.src;
            document.querySelectorAll('.galeri-kucuk').forEach(b => b.classList.remove('secili'));
            btn.classList.add('secili');
        });
    });
})();

// İlan oluşturma: seçilen görsellerin önizlemesi
(function () {
    const input = document.getElementById('gorsel-input');
    const alan = document.getElementById('gorsel-onizleme');
    if (!input || !alan) return;
    input.addEventListener('change', function () {
        alan.innerHTML = '';
        [...input.files].forEach(function (dosya) {
            if (!dosya.type.startsWith('image/')) return;
            const img = document.createElement('img');
            img.src = URL.createObjectURL(dosya);
            img.alt = dosya.name;
            img.onload = () => URL.revokeObjectURL(img.src);
            alan.appendChild(img);
        });
    });
})();

(function () {
    const ANAHTAR = 'ogrenciden.sonKategori';
    const filtre = document.getElementById('kategori-filtre');
    if (!filtre) return;

    const kartlar = document.querySelectorAll('.ilan-kart[data-kategori]');
    const bosMesaj = document.getElementById('filtre-bos');

    function uygula(kategori) {
        let gorunen = 0;
        kartlar.forEach(function (kart) {
            const goster = !kategori || kart.dataset.kategori === kategori;
            kart.hidden = !goster;
            if (goster) gorunen++;
        });
        if (bosMesaj) bosMesaj.hidden = gorunen > 0;
    }

    // Son kullanılan filtreyi geri yükle
    const kayitli = localStorage.getItem(ANAHTAR) || '';
    if ([...filtre.options].some(o => o.value === kayitli)) {
        filtre.value = kayitli;
    }
    uygula(filtre.value);

    filtre.addEventListener('change', function () {
        localStorage.setItem(ANAHTAR, filtre.value);
        uygula(filtre.value);
    });
})();
