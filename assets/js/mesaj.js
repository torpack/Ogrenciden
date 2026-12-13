// Öğrenciden · Mesajlar
// Sayfa yenilenmeden mesaj gönderir ve açık sohbete gelen yeni mesajları birkaç saniyede bir çeker.
// JavaScript kapalıysa form normal POST ile çalışmaya devam eder.
(function () {
    'use strict';

    const akis = document.getElementById('sohbet-akis');
    const form = document.getElementById('sohbet-yaz');
    if (!akis || !form) return;

    const metin = form.querySelector('textarea');
    const gonder = form.querySelector('button[type="submit"]');
    const gorulen = new Set();          // aynı mesaj iki kez eklenmesin (gönderim + yoklama)
    let sohbetId = akis.dataset.sohbet || '';
    let sayi = parseInt(akis.dataset.sayi || '0', 10);
    let gonderiliyor = false;

    const asagi = (yumusak) => akis.scrollTo({ top: akis.scrollHeight, behavior: yumusak ? 'smooth' : 'auto' });
    asagi(false);

    // Yazdıkça büyüyen kutu (en fazla ~6 satır)
    const boyutla = () => {
        metin.style.height = 'auto';
        metin.style.height = Math.min(metin.scrollHeight, 160) + 'px';
    };
    metin.addEventListener('input', boyutla);
    boyutla();
    if (!sohbetId) { metin.focus(); metin.setSelectionRange(metin.value.length, metin.value.length); }

    // Enter gönderir, Shift+Enter yeni satır
    metin.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
            e.preventDefault();
            form.requestSubmit();
        }
    });

    function balonEkle(m) {
        if (gorulen.has(m.id)) return;
        gorulen.add(m.id);
        document.getElementById('sohbet-baslangic')?.remove();

        const gunler = akis.querySelectorAll('.sohbet-gun span');
        if (!gunler.length || gunler[gunler.length - 1].textContent !== 'Bugün') {
            const ayrac = document.createElement('div');
            ayrac.className = 'sohbet-gun';
            ayrac.innerHTML = '<span>Bugün</span>';
            akis.insertBefore(ayrac, document.getElementById('son'));
        }

        const balon = document.createElement('div');
        balon.className = 'balon yeni' + (m.benim ? ' benim' : '');
        const p = document.createElement('p');
        p.textContent = m.metin;                 // metin kaçışlı: HTML olarak yorumlanmaz
        const t = document.createElement('time');
        t.textContent = m.saat;
        balon.append(p, t);
        akis.insertBefore(balon, document.getElementById('son'));

        // Kullanıcı yukarıda eski mesajları okuyorsa aşağı zıplatma
        const altta = akis.scrollHeight - akis.scrollTop - akis.clientHeight < 160;
        if (m.benim || altta) asagi(true);
    }

    function hataGoster(mesaj) {
        let kutu = form.parentElement.querySelector('.sohbet-hata');
        if (!kutu) {
            kutu = document.createElement('div');
            kutu.className = 'bildirim bildirim-hata sohbet-hata';
            form.before(kutu);
        }
        kutu.textContent = mesaj;
        clearTimeout(hataGoster.z);
        hataGoster.z = setTimeout(() => kutu.remove(), 5000);
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const yazi = metin.value.trim();
        if (!yazi || gonderiliyor) return;
        gonderiliyor = true;
        gonder.disabled = true;
        try {
            const yanit = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            const veri = await yanit.json().catch(() => ({ hata: 'Sunucudan beklenmeyen yanıt geldi.' }));
            if (!yanit.ok || veri.hata) { hataGoster(veri.hata || 'Mesaj gönderilemedi.'); return; }

            // İlk mesajla sohbet oluştu: kalıcı adresine geç
            if (!sohbetId) { location.replace('mesajlar.php?s=' + encodeURIComponent(veri.sohbet) + '#son'); return; }

            metin.value = '';
            boyutla();
            balonEkle(veri.mesaj);
            // sayi burada ilerletilmez: araya karşı taraftan mesaj girdiyse yoklama onu da getirsin
            // (kendi mesajımız kimliğiyle tanınır, iki kez eklenmez)
        } catch (_) {
            hataGoster('Bağlantı hatası. Mesaj gönderilemedi.');
        } finally {
            gonderiliyor = false;
            gonder.disabled = false;
            metin.focus();
        }
    });

    // Yeni mesajları yokla (sekme görünürken)
    if (!sohbetId) return;
    const rozet = () => document.getElementById('mesaj-rozet');
    async function yokla() {
        if (document.hidden || gonderiliyor) return;
        try {
            const yanit = await fetch(`mesaj-api.php?s=${encodeURIComponent(sohbetId)}&sayi=${sayi}`, { credentials: 'same-origin' });
            if (!yanit.ok) return;
            const veri = await yanit.json();
            veri.mesajlar.forEach(balonEkle);
            sayi = Math.max(sayi, veri.sayi);
            const r = rozet();
            if (r) { r.textContent = veri.okunmamis; r.hidden = !veri.okunmamis; }
        } catch (_) { /* geçici bağlantı sorunu: bir sonraki yoklamada tekrar dener */ }
    }
    setInterval(yokla, 4000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) yokla(); });
})();
