// Tarayıcıya özgü bilgiler localStorage'da tutulur (teknik gereksinim).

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
