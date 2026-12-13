// Öğrenciden · istemci tarafı
// Tarayıcıya özgü bilgiler localStorage'da tutulur (teknik gereksinim):
//   - ogrenciden.gorunum     : liste / galeri görünüm tercihi
//   - ogrenciden.sonGezilen  : son bakılan ilanlar (en fazla 5)

const DEPO = {
    oku(anahtar, varsayilan) {
        try {
            const v = localStorage.getItem(anahtar);
            return v === null ? varsayilan : JSON.parse(v);
        } catch (e) {
            return varsayilan;
        }
    },
    yaz(anahtar, deger) {
        try { localStorage.setItem(anahtar, JSON.stringify(deger)); } catch (e) { /* gizli mod vb. */ }
    },
};

// ---------- Liste / galeri görünümü ----------
(function () {
    const liste = document.getElementById('ilan-listesi');
    const butonlar = document.querySelectorAll('[data-gorunum]');
    if (!liste || !butonlar.length) return;

    function uygula(gorunum) {
        liste.classList.toggle('gorunum-liste', gorunum === 'liste');
        liste.classList.toggle('gorunum-galeri', gorunum === 'galeri');
        butonlar.forEach(b => b.classList.toggle('secili', b.dataset.gorunum === gorunum));
    }

    uygula(DEPO.oku('ogrenciden.gorunum', 'galeri') === 'liste' ? 'liste' : 'galeri');
    butonlar.forEach(function (b) {
        b.addEventListener('click', function () {
            DEPO.yaz('ogrenciden.gorunum', b.dataset.gorunum);
            uygula(b.dataset.gorunum);
        });
    });
})();

// ---------- Son gezilen ilanlar ----------
(function () {
    const ANAHTAR = 'ogrenciden.sonGezilen';

    // İlan detayındaysak bu ilanı listenin başına ekle
    const detay = document.getElementById('ilan-detay');
    if (detay) {
        const d = detay.dataset;
        let liste = DEPO.oku(ANAHTAR, []).filter(i => i && i.id !== d.id);
        liste.unshift({ id: d.id, baslik: d.baslik, fiyat: d.fiyat, kapak: d.kapak });
        DEPO.yaz(ANAHTAR, liste.slice(0, 5));
    }

    // Silinmiş/kaldırılmış ilan açıldıysa listeden çıkar
    const yok = document.getElementById('ilan-yok');
    if (yok && yok.dataset.id) {
        DEPO.yaz(ANAHTAR, DEPO.oku(ANAHTAR, []).filter(i => i && i.id !== yok.dataset.id));
    }

    // Ana sayfadaysak kenar çubuğunda göster
    const panel = document.getElementById('son-gezilenler');
    if (!panel) return;
    const liste = DEPO.oku(ANAHTAR, []);
    if (!Array.isArray(liste) || !liste.length) return;

    const ul = panel.querySelector('ul');
    liste.forEach(function (i) {
        if (!i || !/^[a-f0-9]{12}$/.test(i.id)) return;
        const li = document.createElement('li');
        const a = document.createElement('a');
        a.href = 'ilan.php?id=' + i.id;

        const gorsel = document.createElement(i.kapak ? 'img' : 'span');
        gorsel.className = 'sg-gorsel';
        if (i.kapak) { gorsel.src = i.kapak; gorsel.alt = ''; }

        const metin = document.createElement('span');
        const baslik = document.createElement('span');
        baslik.className = 'sg-baslik';
        baslik.textContent = i.baslik;
        const fiyat = document.createElement('span');
        fiyat.className = 'sg-fiyat';
        fiyat.textContent = i.fiyat;
        metin.append(baslik, fiyat);

        a.append(gorsel, metin);
        li.appendChild(a);
        ul.appendChild(li);
    });
    panel.hidden = !ul.children.length;
})();

// ---------- İlan detayı galerisi ----------
(function () {
    const ana = document.getElementById('galeri-ana');
    const no = document.getElementById('galeri-no');
    const kucukler = document.querySelectorAll('.galeri-kucuk');
    if (!ana || !kucukler.length) return;

    let secili = 0;
    function goster(i) {
        secili = (i + kucukler.length) % kucukler.length;
        const btn = kucukler[secili];
        ana.src = btn.dataset.src;
        if (no) no.textContent = btn.dataset.no;
        kucukler.forEach(b => b.classList.toggle('secili', b === btn));
    }

    kucukler.forEach((btn, i) => btn.addEventListener('click', () => goster(i)));
    // Ok tuşlarıyla gezinme
    document.addEventListener('keydown', function (e) {
        if (e.target.closest('input, textarea, select')) return;
        if (e.key === 'ArrowRight') goster(secili + 1);
        if (e.key === 'ArrowLeft') goster(secili - 1);
    });
})();

// ---------- AI değerlendirmesi bitene kadar durumu yokla ----------
(function () {
    const kutu = document.getElementById('ai-bekliyor');
    if (!kutu) return;
    let deneme = 0;
    const zamanlayici = setInterval(async function () {
        if (++deneme > 60) { clearInterval(zamanlayici); return; } // en fazla ~5 dk
        try {
            const r = await fetch('ai-durum.php?id=' + encodeURIComponent(kutu.dataset.id), { cache: 'no-store' });
            const veri = await r.json();
            if (veri.durum === 'hazir' || veri.durum === 'hata') {
                clearInterval(zamanlayici);
                location.reload();
            }
        } catch (e) { /* bir sonraki denemede tekrar */ }
    }, 5000);
})();

// ---------- Yönetim paneli: silme gibi işlemlerde onay iste ----------
document.querySelectorAll('form[data-onay]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
        if (!confirm(form.dataset.onay)) e.preventDefault();
    });
});

// ---------- İlan oluşturma: fotoğraf önizlemesi ----------
(function () {
    const input = document.getElementById('gorsel-input');
    const alan = document.getElementById('gorsel-onizleme');
    if (!input || !alan) return;

    // Düzenlemede mevcut fotoğraflar zaten var: yeniler kapak değil, "Yeni" etiketi alır
    const etiketMetni = alan.dataset.etiket;

    input.addEventListener('change', function () {
        alan.innerHTML = '';
        [...input.files].filter(f => f.type.startsWith('image/')).forEach(function (dosya, i) {
            const kutu = document.createElement('div');
            const kapak = !etiketMetni && i === 0;
            kutu.className = 'onizleme-oge' + (kapak ? ' kapak' : '');
            const img = document.createElement('img');
            img.src = URL.createObjectURL(dosya);
            img.alt = dosya.name;
            img.onload = () => URL.revokeObjectURL(img.src);
            kutu.appendChild(img);
            if (kapak || etiketMetni) {
                const etiket = document.createElement('span');
                etiket.className = 'kapak-etiket';
                etiket.textContent = etiketMetni || 'Kapak';
                kutu.appendChild(etiket);
            }
            alan.appendChild(kutu);
        });
    });
})();

// ---------- Mobil: alttan açılan filtre paneli ----------
(function () {
    const kenar = document.getElementById('kenar');
    if (!kenar) return;
    const ac = (acik) => {
        document.body.classList.toggle('filtre-acik', acik);
        kenar.setAttribute('aria-modal', acik ? 'true' : 'false');
    };
    document.querySelectorAll('[data-filtre-ac]').forEach(b => b.addEventListener('click', () => ac(true)));
    document.querySelectorAll('[data-filtre-kapat]').forEach(b => b.addEventListener('click', () => ac(false)));
    // Panelin dışına dokununca kapan
    document.addEventListener('click', (e) => {
        if (document.body.classList.contains('filtre-acik') && !kenar.contains(e.target) && !e.target.closest('[data-filtre-ac]')) ac(false);
    });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') ac(false); });
})();

// ---------- Mobil: geri butonu (siteden gelindiyse tarayıcı geçmişine döner) ----------
document.querySelectorAll('[data-geri]').forEach(function (a) {
    a.addEventListener('click', function (e) {
        try {
            if (document.referrer && new URL(document.referrer).origin === location.origin && history.length > 1) {
                e.preventDefault();
                history.back();
            }
        } catch (_) { /* geçersiz referrer: bağlantı normal çalışır */ }
    });
});
// ---------- Mobil galeri: kaydırdıkça alttaki noktalar ----------
(function () {
    const kutu = document.getElementById('galeri-kaydir');
    if (!kutu) return;
    const serit = kutu.querySelector('.galeri-serit');
    const noktalar = kutu.querySelectorAll('.galeri-noktalar span');
    if (!noktalar.length) return;
    serit.addEventListener('scroll', function () {
        const i = Math.round(serit.scrollLeft / serit.clientWidth);
        noktalar.forEach((n, j) => n.classList.toggle('aktif', i === j));
    }, { passive: true });
})();
// ---------- Yönetim › Veri Tarayıcısı: JSON editörü ----------
(function () {
    const alan = document.getElementById('veri-json');
    if (!alan) return;
    const form = document.getElementById('veri-editor');
    const durum = document.getElementById('veri-json-durum');

    function denetle() {
        try {
            const v = JSON.parse(alan.value);
            const nesne = v && typeof v === 'object' && !Array.isArray(v);
            durum.textContent = nesne ? '● Geçerli JSON' : '● Kayıt bir nesne olmalı: { … }';
            durum.className = 'veri-json-durum ' + (nesne ? 'gecerli' : 'hatali');
            return nesne ? v : null;
        } catch (hata) {
            // Hata konumunu satır numarasına çevir
            const konum = /position (\d+)/.exec(hata.message);
            const satir = konum ? alan.value.slice(0, +konum[1]).split('\n').length : null;
            durum.textContent = '● JSON hatası' + (satir ? ' (satır ' + satir + ')' : '');
            durum.className = 'veri-json-durum hatali';
            return null;
        }
    }
    alan.addEventListener('input', denetle);
    denetle();

    document.getElementById('veri-bicimlendir')?.addEventListener('click', function () {
        const v = denetle();
        if (v) alan.value = JSON.stringify(v, null, 4);
    });

    let kacis = false; // Esc'ye basıldıktan sonraki Tab normal şekilde alandan çıkar (klavye tuzağı olmasın)
    alan.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { kacis = true; return; }
        if (e.key === 'Tab' && !e.shiftKey && !kacis) {     // Tab girinti ekler
            e.preventDefault();
            const s = alan.selectionStart;
            alan.setRangeText('    ', s, alan.selectionEnd, 'end');
        }
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            e.preventDefault();
            form.requestSubmit();
        }
        if (e.key !== 'Shift') kacis = false;
    });
})();

// ---------- Favori (kalp) butonu: sayfayı yenilemeden ekle / çıkar ----------
document.querySelectorAll('.favori-form').forEach(function (form) {
    const btn = form.querySelector('.favori-btn');
    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (btn.disabled) return;
        btn.disabled = true;
        try {
            const yanit = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
            const veri = await yanit.json();
            if (yanit.status === 401 && veri.giris) { location.href = veri.giris; return; }
            if (!yanit.ok) { alert(veri.hata || 'İşlem yapılamadı.'); return; }
            btn.classList.toggle('favoride', veri.favori);
            btn.setAttribute('aria-pressed', veri.favori ? 'true' : 'false');
            btn.querySelector('.favori-yazi').textContent = veri.favori ? 'Favorilerde' : 'Favorilere ekle';
            if (veri.favori) { btn.classList.remove('favori-atim'); void btn.offsetWidth; btn.classList.add('favori-atim'); }
            const sayi = document.getElementById('favori-sayi');
            if (sayi) sayi.textContent = veri.sayi;
            const satir = document.getElementById('favori-satir');
            if (satir) satir.hidden = !veri.sayi;
        } catch (_) {
            form.submit();   // ağ hatasında normal gönderime düş
        } finally {
            btn.disabled = false;
        }
    });
});
