// Öğrenciden · Ana sayfa kaydırmalı tanıtım
// Sakin, editoryal bir sahne: taş beyazı zemin, ince ızgara, kâğıt gibi süzülen gerçek ilan
// ve kategori kartları. Önünde buzlu sıvı cam mercek (cam.js) kaydırdıkça şekil değiştirir:
//   0 açılış (başlığı saran hap) → 1 ilan ver (telefon) → 2 yapay zekâ (kart) → 3 güven (daire)
(function () {
    'use strict';

    const bolum = document.getElementById('tanitim');
    if (!bolum) return;

    const sahne = bolum.querySelector('.tanitim-sahne');
    const zemin = document.getElementById('tanitim-zemin');
    const glc = document.getElementById('tanitim-cam');
    const yedek = document.getElementById('cam-yedek');
    const mercek = document.getElementById('mercek-icerik');
    const ipucu = document.getElementById('kaydir-ipucu');
    const metinler = [...bolum.querySelectorAll('.adim-metin')];
    const acilisBaslik = bolum.querySelector('.acilis h1');
    const katmanlar = [...bolum.querySelectorAll('.mercek-katman')];
    const aiSatirlar = [...bolum.querySelectorAll('.mini-ai-satir')];
    const veri = JSON.parse(bolum.dataset.sahne || '{}');

    const ctx = zemin.getContext('2d');
    const cam = window.Cam ? Cam.olustur(glc, zemin) : null;
    if (!cam) bolum.classList.add('cam-yok');
    const azHareket = matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- Yardımcılar ---------- */
    const sinirla = (v, a = 0, b = 1) => Math.min(b, Math.max(a, v));
    const yumusak = (a, b, x) => { const t = sinirla((x - a) / (b - a)); return t * t * (3 - 2 * t); };
    const karistir = (a, b, t) => a + (b - a) * t;
    const FONT = '-apple-system, BlinkMacSystemFont, "SF Pro Display", Inter, "Segoe UI", sans-serif';

    // Palet: taş beyazı zemin, mürekkep siyahı
    const ZEMIN = '#efeee9';
    const MUREKKEP = '17,17,17';

    /* ---------- Boyutlar ---------- */
    let W = 0, H = 0, DPR = 1, mobil = false;
    function boyutla() {
        W = sahne.clientWidth;
        H = sahne.clientHeight;
        mobil = W < 900;
        DPR = Math.min(window.devicePixelRatio || 1, 1.5);
        const sinir = 2.6e6;
        if (W * H * DPR * DPR > sinir) DPR = Math.sqrt(sinir / (W * H));
        zemin.width = glc.width = Math.round(W * DPR);
        zemin.height = glc.height = Math.round(H * DPR);
        if (cam) cam.boyutla();
        kartlariKur();
        baslikOlc();
    }

    /* ---------- Kartlar: gerçek ilanlar + kategori etiketleri ---------- */
    function yuvarlak(c, x, y, w, h, r) {
        c.beginPath();
        c.moveTo(x + r, y);
        c.arcTo(x + w, y, x + w, y + h, r);
        c.arcTo(x + w, y + h, x, y + h, r);
        c.arcTo(x, y + h, x, y, r);
        c.arcTo(x, y, x + w, y, r);
        c.closePath();
    }
    function sigdir(c, metin, genislik) {
        if (c.measureText(metin).width <= genislik) return metin;
        while (metin.length > 1 && c.measureText(metin + '…').width > genislik) metin = metin.slice(0, -1);
        return metin + '…';
    }

    // Her kart bir kez ekran dışı bir canvas'a (gölgesiyle) çizilir, sonra her karede sadece kopyalanır
    function kartCiz(kart, s) {
        const fotolu = !!kart.resim;
        const w = s, h = fotolu ? s * 1.3 : s * .64;
        const pay = 40;                                   // gölge payı
        const o = document.createElement('canvas');
        o.width = Math.ceil((w + pay * 2) * DPR);
        o.height = Math.ceil((h + pay * 2) * DPR);
        const c = o.getContext('2d');
        c.scale(DPR, DPR);
        c.translate(pay, pay);

        c.save();
        c.shadowColor = 'rgba(0,0,0,.07)';
        c.shadowBlur = 28;
        c.shadowOffsetY = 12;
        yuvarlak(c, 0, 0, w, h, 14);
        c.fillStyle = '#fff';
        c.fill();
        c.restore();
        yuvarlak(c, .5, .5, w - 1, h - 1, 14);
        c.strokeStyle = 'rgba(0,0,0,.06)';
        c.stroke();

        const ic = s * .07;
        if (fotolu) {
            const r = kart.resim, kare = w - ic * 2;
            c.save();
            yuvarlak(c, ic, ic, kare, kare, 9);
            c.clip();
            c.fillStyle = '#f2f1ed';
            c.fillRect(ic, ic, kare, kare);
            if (r.complete && r.naturalWidth) {
                const k = Math.max(kare / r.naturalWidth, kare / r.naturalHeight);
                const rw = r.naturalWidth * k, rh = r.naturalHeight * k;
                c.drawImage(r, ic + (kare - rw) / 2, ic + (kare - rh) / 2, rw, rh);
            }
            c.restore();
            c.fillStyle = `rgb(${MUREKKEP})`;
            c.font = `500 ${Math.round(s * .075)}px ${FONT}`;
            c.textBaseline = 'alphabetic';
            c.fillText(sigdir(c, kart.baslik, w - ic * 2), ic, kare + ic + s * .12);
            c.font = `700 ${Math.round(s * .095)}px ${FONT}`;
            c.fillText(kart.fiyat, ic, kare + ic + s * .25);
        } else {
            c.fillStyle = 'rgba(17,17,17,.45)';
            c.font = `500 ${Math.round(s * .062)}px ${FONT}`;
            c.textBaseline = 'top';
            c.fillText('Kategori', ic * 1.2, ic * 1.2);
            c.textAlign = 'right';
            c.fillText(kart.sayi, w - ic * 1.2, ic * 1.2);
            c.textAlign = 'left';
            c.textBaseline = 'alphabetic';
            c.fillStyle = `rgb(${MUREKKEP})`;
            let fs = Math.round(s * .15);
            c.font = `600 ${fs}px ${FONT}`;
            while (c.measureText(kart.baslik).width > w - ic * 2.4 && fs > 10) { fs--; c.font = `600 ${fs}px ${FONT}`; }
            c.fillText(kart.baslik, ic * 1.2, h - ic * 1.3);
        }
        return { tuval: o, w: w + pay * 2, h: h + pay * 2, pay };
    }

    const fotoKartlar = (veri.ilanlar || []).map(i => {
        const r = new Image();
        r.decoding = 'async';
        r.src = i.u;
        r.onload = () => kartlariKur();
        return { resim: r, baslik: i.b, fiyat: i.f };
    });
    const etiketKartlar = (veri.kategoriler || []).map(k => ({ baslik: k.ad, sayi: k.sayi + ' ilan' }));

    let kartlar = [];
    function kartlariKur() {
        if (!W) return;
        const tekil = [...fotoKartlar, ...etiketKartlar];
        if (!tekil.length) { kartlar = []; return; }
        const sutunlar = mobil ? [.03, .53] : [.03, .22, .41, .6, .79];
        const hiz = mobil ? [.7, 1] : [.62, .95, .5, 1, .76];
        const adet = Math.min(tekil.length * 2, mobil ? 8 : 14);
        kartlar = [];
        for (let i = 0; i < adet; i++) {
            const sut = i % sutunlar.length;
            const derinlik = hiz[sut];
            const boyut = (mobil ? 120 : 150) + derinlik * (mobil ? 30 : 60);
            kartlar.push({
                sprite: kartCiz(tekil[i % tekil.length], boyut),
                derinlik,
                x: W * sutunlar[sut] + ((i * 53) % 40) - 20,
                y: Math.floor(i / sutunlar.length) * H * .55 + ((sut * .37) % 1) * H * .5,
            });
        }
    }

    /* ---------- Sahne çizimi ---------- */
    function zeminCiz(t, ilerleme, s) {
        ctx.setTransform(DPR, 0, 0, DPR, 0, 0);
        ctx.fillStyle = ZEMIN;
        ctx.fillRect(0, 0, W, H);

        // İnce ızgara
        const sutun = mobil ? 4 : 12;
        ctx.fillStyle = `rgba(${MUREKKEP},.055)`;
        for (let i = 1; i < sutun; i++) ctx.fillRect(Math.round(W * i / sutun), 0, 1, H);
        const adim = 120, kayma = (ilerleme * H * .6) % adim;
        for (let y = -kayma; y < H; y += adim) ctx.fillRect(0, Math.round(y), W, 1);

        // Dev, çok soluk kategori yazıları (cam kenarında kırılınca belirir)
        const kelimeler = (veri.kategoriler || []).map(k => k.kisa);
        if (kelimeler.length) {
            const fs = Math.min(H * .2, W * .15);
            ctx.font = `700 ${fs}px ${FONT}`;
            ctx.textBaseline = 'alphabetic';
            ctx.fillStyle = `rgba(${MUREKKEP},.06)`;
            const satir = fs * 1.02, toplam = kelimeler.length * satir;
            const akis = ilerleme * H * .9;
            for (let i = 0; i < kelimeler.length * 2; i++) {
                const y = (((i * satir - akis) % (toplam * 2)) + toplam * 2) % (toplam * 2) - satir;
                if (y > -satir && y < H + satir) ctx.fillText(kelimeler[i % kelimeler.length] + '.', W * (mobil ? .04 : .03), y + fs);
            }
        }

        // Süzülen kartlar; metin hangi taraftaysa oradaki kartlar silikleşir
        const tur = H + 700, akis = ilerleme * H * 1.7;
        const silik = yumusak(.35, .85, s);
        for (const k of kartlar) {
            const y = (((k.y - akis * k.derinlik - t * 5 * k.derinlik) % tur) + tur) % tur - 350;
            const sp = k.sprite;
            const mx = k.x + (sp.w - sp.pay * 2) / 2, my = y + (sp.h - sp.pay * 2) / 2;
            let a = .55 + k.derinlik * .45;
            const ortada = Math.abs(mx - W / 2) < (mobil ? W : W * .3);
            const acilisSilik = 1 - yumusak(.25, .75, s);
            if (ortada && my > H * .5) a *= 1 - acilisSilik * .9;    // açılış metni ve butonların arkası
            if (mobil) a *= 1 - silik * .8 * (my < H * .45 ? 1 : 0);
            else a *= 1 - silik * .75 * (mx < W * .5 ? 1 : 0);
            ctx.globalAlpha = a;
            ctx.drawImage(sp.tuval, k.x - sp.pay, y - sp.pay, sp.w, sp.h);
        }
        ctx.globalAlpha = 1;
    }

    /* ---------- Merceğin adım adım şekli ---------- */
    let baslikKutu = null;
    let metinAltlari = []; // her adımın metninin sahnedeki alt kenarı (mobilde mercek bunun altından başlar)
    function baslikOlc() {
        // offsetTop/Height transform'u (kayma animasyonunu) saymaz: metnin dinlenme konumu
        metinAltlari = metinler.map(el => el.offsetTop + el.offsetHeight);
        if (!acilisBaslik) return;
        const s = sahne.getBoundingClientRect(), b = acilisBaslik.getBoundingClientRect();
        const kay = parseFloat(acilisBaslik.parentElement.style.getPropertyValue('--kay')) || 0;
        baslikKutu = { x: b.left - s.left + b.width / 2, y: b.top - s.top + b.height / 2 - kay, w: b.width, h: b.height };
    }
    function acilisKare(padX, padY, r) {
        const b = baslikKutu || { x: W / 2, y: H * .42, w: W * .7, h: H * .3 };
        return { x: b.x, y: b.y, w: Math.min(W - 16, b.w + padX * 2), h: b.h + padY * 2, r, ton: .28 };
    }
    function kare(i) {
        if (mobil) {
            // Mercek, üstteki metin ile alttaki yüzen menü arasındaki boşluğa sığar
            // (≤760px'te alt menü 62px + 10px boşluk + güvenli alan; üstüne 24px nefes payı)
            // Üst sınır: o adımın metninin bittiği yer + nefes payı (metin kaç satır olursa olsun üstüne binmez)
            const ust = Math.max(H * .3, (metinAltlari[i] || H * .4) + 14);
            const alt = H - (W <= 760 ? 96 : 24);
            const bos = Math.max(160, alt - ust);
            const cy = ust + bos / 2;
            const yuvarlak = Math.min(W * .62, bos * .8);
            return [
                acilisKare(18, 20, 34),
                { x: W / 2, y: cy, w: Math.min(W * .64, 280), h: Math.min(bos, 460), r: 40, ton: .52 },
                { x: W / 2, y: cy, w: Math.min(W * .88, 380), h: Math.min(bos * .8, 300), r: 30, ton: .55 },
                { x: W / 2, y: cy, w: yuvarlak, h: yuvarlak, r: 999, ton: .72 },
            ][i];
        }
        const sag = W * .7;
        return [
            acilisKare(72, 40, 64),
            { x: sag, y: H / 2, w: Math.min(310, H * .4), h: Math.min(H * .78, 620), r: 52, ton: .52 },
            { x: sag, y: H / 2, w: Math.min(440, W * .36), h: Math.min(380, H * .6), r: 34, ton: .55 },
            { x: sag, y: H / 2, w: Math.min(340, H * .5), h: Math.min(340, H * .5), r: 999, ton: .55 },
        ][i];
    }
    function mercekSekli(s) {
        const i = Math.min(2, Math.floor(s));
        const f = yumusak(.18, .82, s - i);
        const a = kare(i), b = kare(i + 1), o = {};
        for (const k in a) o[k] = karistir(a[k], b[k], f);
        o.r = Math.min(o.r, Math.min(o.w, o.h) / 2);
        return o;
    }

    /* ---------- Kaydırma ---------- */
    function ilerlemeHesapla() {
        const kutu = bolum.getBoundingClientRect();
        return sinirla(-kutu.top / ((kutu.height - H) || 1));
    }

    function adimGuncelle(s, ilerleme) {
        metinler.forEach((el, i) => {
            const d = s - i;
            const op = 1 - yumusak(.16, .46, Math.abs(d));
            el.style.opacity = op.toFixed(3);
            el.style.setProperty('--kay', (-d * 50).toFixed(1) + 'px');
            el.style.visibility = op < .01 ? 'hidden' : 'visible';
            el.style.pointerEvents = op > .6 ? 'auto' : 'none';
        });
        katmanlar.forEach(el => {
            const op = 1 - yumusak(.12, .4, Math.abs(s - +el.dataset.adim));
            el.style.opacity = op.toFixed(3);
            el.style.pointerEvents = op > .6 ? 'auto' : 'none';
            el.style.transform = `scale(${(.95 + op * .05).toFixed(3)})`;
        });
        const dolum = yumusak(1.6, 2.1, s);
        aiSatirlar.forEach((satir, i) => {
            const kac = Math.round((+satir.dataset.puan || 0) * sinirla(dolum * 1.4 - i * .2));
            satir.querySelectorAll('.yildiz').forEach((y, j) => y.classList.toggle('dolu', j < kac));
        });
        if (ipucu) ipucu.style.opacity = String(1 - yumusak(0, .03, ilerleme));
    }

    function mercekYerlestir(m) {
        const kutu = {
            left: (m.x - m.w / 2) + 'px', top: (m.y - m.h / 2) + 'px',
            width: m.w + 'px', height: m.h + 'px', borderRadius: m.r + 'px',
        };
        Object.assign(mercek.style, kutu);
        if (!cam) Object.assign(yedek.style, kutu);
    }

    /* ---------- Döngü ---------- */
    let T = 0, son = performance.now(), gorunur = true, kareNo = 0;
    function dongu(simdi) {
        kareNo = 0;
        const dt = Math.min((simdi - son) / 1000, .1);
        son = simdi;
        if (!azHareket) T += dt;

        const ilerleme = ilerlemeHesapla();
        const s = sinirla(ilerleme * 3.5 - .2, 0, 3);
        const m = mercekSekli(s);

        zeminCiz(T, ilerleme, s);
        if (cam) {
            cam.dokuGuncelle();
            cam.ciz({
                ...m, dpr: DPR,
                kirilma: mobil ? 44 : 64, kenar: mobil ? 34 : 54, renk: .22, buz: 7, parlama: 1,
                tonRengi: [.99, .988, .982], golge: .2, koyuKenar: .06,
            });
        }
        mercekYerlestir(m);
        adimGuncelle(s, ilerleme);
        if (gorunur) kareNo = requestAnimationFrame(dongu);
    }
    function baslat() {
        if (!kareNo) { son = performance.now(); kareNo = requestAnimationFrame(dongu); }
    }
    new IntersectionObserver(g => { gorunur = g[0].isIntersecting; if (gorunur) baslat(); }).observe(bolum);

    addEventListener('resize', boyutla);
    boyutla();
    if (document.fonts) document.fonts.ready.then(() => { kartlariKur(); baslikOlc(); });
    baslat();

    /* ---------- Tanıtım sonrası: belirerek gelen bölümler ---------- */
    const belirenler = document.querySelectorAll('.belir');
    if ('IntersectionObserver' in window) {
        const g = new IntersectionObserver(girdiler => {
            girdiler.forEach(gr => { if (gr.isIntersecting) { gr.target.classList.add('gorunur'); g.unobserve(gr.target); } });
        }, { threshold: .18, rootMargin: '0px 0px -40px 0px' });
        belirenler.forEach(el => g.observe(el));
    } else {
        belirenler.forEach(el => el.classList.add('gorunur'));
    }
})();
