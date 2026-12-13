// =====================================================================
// Mobil alt menü: liquid glass hap
//   - Seçim göstergesi yay fiziğiyle hareket eder (hafif salınır)
//   - Basınca gösterge kalkar, büyür ve ikonların üstünde cam merceğe döner
//   - Basılı tutunca (odak) daha da büyür
//   - Parmakla sağa sola sürüklenir; hıza göre uzar, bırakınca en yakın sekmeye oturur
//   - Hap da basınca esner, bırakınca jöle gibi geri yaylanır; dokunulan yerden dalga yayılır
//   - Chromium'da kenarlar SVG yer değiştirme haritasıyla gerçekten bükülür (kırılma)
// =====================================================================
(function () {
    const hap = document.getElementById('sekme-hap');
    if (!hap) return;
    const gosterge = hap.querySelector('.sekme-gosterge');
    const sekmeler = [...hap.querySelectorAll('.alt-sekme')];
    const adresler = sekmeler.map(s => s.href);
    const aktif = parseInt(hap.dataset.aktif, 10);
    const azHareket = matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Dalgalar hapın dışına taşmasın diye kırpma katmanı
    const kirp = document.createElement('span');
    kirp.className = 'sekme-hap-kirp';
    hap.prepend(kirp);

    // ---------- Ölçüler ----------
    let merkezler = [], genislik = 0, hapGen = 0;
    function olc() {
        const r = hap.getBoundingClientRect();
        hapGen = r.width;
        merkezler = sekmeler.map(s => { const b = s.getBoundingClientRect(); return b.left - r.left + b.width / 2; });
        genislik = sekmeler[0].getBoundingClientRect().width;
        gosterge.style.width = genislik + 'px';
    }
    olc();

    // ---------- Yay (sönümlü harmonik) ----------
    function yay(deger, sertlik, sonum) {
        return { x: deger, v: 0, hedef: deger, k: sertlik, c: sonum };
    }
    function adim(y, dt) {
        const a = -y.k * (y.x - y.hedef) - y.c * y.v;
        y.v += a * dt;
        y.x += y.v * dt;
    }
    const durdu = y => Math.abs(y.x - y.hedef) < 0.002 && Math.abs(y.v) < 0.02;

    const baslangic = aktif >= 0 ? aktif : 0;
    // Önceki sayfadaki sekmeden kayarak gelsin (sayfa değişse de hareket kesintisiz görünür)
    // Önceki sayfa göstergeyi bu sekmeye taşıyıp ayrıldıysa, burada havada başlayıp yerine otursun
    const gelis = parseInt(sessionStorage.getItem('ogrenciden.sekme') ?? '', 10);
    const havada = gelis === aktif && aktif >= 0 && !azHareket;
    const onceki = baslangic;
    sessionStorage.removeItem('ogrenciden.sekme');

    const X = yay(merkezler[onceki], 520, 30);      // gösterge konumu (px) - hafif salınım
    const S = yay(havada ? 1.18 : 1, 420, 17);   // kalkma ölçeği - daha zıplak
    const H = yay(1, 360, 14);                      // hapın kendi esnemesi - jöle
    const K = yay(0, 300, 22);                      // kenarda lastik gibi kayma
    X.hedef = merkezler[baslangic];
    S.hedef = 1;
    if (aktif < 0) gosterge.classList.add('gizli-gosterge');
    if (havada) hap.classList.add('kalkik');

    // ---------- Çizim döngüsü ----------
    let calisiyor = false, sonZaman = 0;
    function ciz() {
        const vx = X.v;
        // Hıza göre uzama: hızlı kaydırınca damla gibi yatayda uzar, dikeyde incelir
        const uzama = Math.min(Math.abs(vx) / 2600, 0.38);
        const sx = S.x * (1 + uzama), sy = S.x * (1 - uzama * 0.45);
        gosterge.style.transform = `translate3d(${X.x - genislik / 2}px,0,0) scale(${sx},${sy})`;
        const h = H.x;
        hap.style.transform = `translate3d(${K.x}px,0,0) scale(${h + Math.abs(K.x) / 900},${2 - h})`;
    }
    function dongu(t) {
        const dt = Math.min((t - sonZaman) / 1000 || 0.016, 0.032);
        sonZaman = t;
        // Küçük alt adımlar: yüksek sertlikte kararlı kalsın
        for (let i = 0; i < 4; i++) { [X, S, H, K].forEach(y => adim(y, dt / 4)); }
        ciz();
        if (hap.classList.contains('kalkik') && !basili && S.x < 1.025) hap.classList.remove('kalkik');
        if (basili || ![X, S, H, K].every(durdu)) {
            requestAnimationFrame(dongu);
        } else {
            [X, S, H, K].forEach(y => { y.x = y.hedef; y.v = 0; });
            ciz();
            calisiyor = false;
        }
    }
    function baslat() {
        if (calisiyor) return;
        calisiyor = true;
        sonZaman = performance.now();
        requestAnimationFrame(dongu);
    }
    if (azHareket) { [X, S].forEach(y => y.x = y.hedef); ciz(); } else { ciz(); baslat(); }

    // ---------- Dalga ----------
    function dalga(x, y) {
        if (azHareket) return;
        const d = document.createElement('span');
        d.className = 'sekme-dalga';
        d.style.left = x + 'px';
        d.style.top = y + 'px';
        kirp.appendChild(d);
        d.addEventListener('animationend', () => d.remove());
    }

    // ---------- Dokunma / sürükleme ----------
    let basili = false, surukleniyor = false, baslaX = 0, odakZaman = 0, kimlik = null;
    const enYakin = x => merkezler.reduce((en, m, i) => Math.abs(m - x) < Math.abs(merkezler[en] - x) ? i : en, 0);
    const yerel = e => { const r = hap.getBoundingClientRect(); return { x: e.clientX - r.left, y: e.clientY - r.top }; };

    hap.addEventListener('pointerdown', function (e) {
        if (e.button !== 0 || basili) return;
        olc();
        basili = true; surukleniyor = false; kimlik = e.pointerId;
        hap.setPointerCapture(e.pointerId);
        const p = yerel(e);
        baslaX = p.x;
        gosterge.classList.remove('gizli-gosterge');
        hap.classList.add('kalkik');
        X.hedef = merkezler[enYakin(p.x)];   // basılan sekmeye atlar
        S.hedef = 1.22;                      // kalkar
        H.hedef = 1.035;                     // hap hafifçe şişer
        dalga(p.x, p.y);
        clearTimeout(odakZaman);
        odakZaman = setTimeout(() => { if (basili) { S.hedef = 1.42; H.hedef = 1.05; if (navigator.vibrate) navigator.vibrate(8); } }, 380);
        baslat();
    });

    hap.addEventListener('pointermove', function (e) {
        if (!basili || e.pointerId !== kimlik) return;
        const p = yerel(e);
        if (!surukleniyor && Math.abs(p.x - baslaX) > 5) surukleniyor = true;
        if (!surukleniyor) return;
        const min = merkezler[0], max = merkezler[merkezler.length - 1];
        X.hedef = Math.max(min, Math.min(max, p.x));
        // Kenardan taşınca hap lastik gibi o yöne esner
        const tasma = p.x < min ? p.x - min : p.x > max ? p.x - max : 0;
        K.hedef = Math.sign(tasma) * Math.min(Math.abs(tasma) * 0.18, 14);
    });

    function birak(e, iptal) {
        if (!basili || (e && e.pointerId !== kimlik)) return;
        basili = false;
        clearTimeout(odakZaman);
        const hedefNo = iptal ? baslangic : enYakin(X.hedef);
        X.hedef = merkezler[aktif >= 0 || !iptal ? hedefNo : 0];
        S.hedef = 1;
        H.hedef = 1;
        K.hedef = 0;
        H.v -= 1.6;    // bırakınca jöle gibi bir kez sıkışıp açılsın
        if (!iptal && e) { const p = yerel(e); dalga(p.x, p.y); }
        baslat();
        if (!iptal && hedefNo !== aktif) {
            sessionStorage.setItem('ogrenciden.sekme', String(hedefNo));
            const url = adresler[hedefNo];
            setTimeout(() => { location.href = url; }, azHareket ? 0 : 230);
        } else if (!iptal && aktif < 0) {
            gosterge.classList.add('gizli-gosterge');
        } else if (!iptal && hedefNo === aktif && !surukleniyor) {
            window.scrollTo({ top: 0, behavior: 'smooth' });   // seçili sekmeye tekrar dokununca başa dön
        }
    }
    hap.addEventListener('pointerup', e => birak(e, false));
    hap.addEventListener('pointercancel', e => birak(e, true));
    hap.addEventListener('lostpointercapture', e => { if (basili) birak(e, false); });

    // Telefonda bağlantıya basılı tutunca tarayıcı kendi menüsünü açıp ("bağlantıyı kopyala")
    // sürüklemeyi çalıyor. Bu yüzden JS varken sekmeler bağlantı olmaktan çıkar: href data-href'e taşınır,
    // yönlendirmeyi biz yaparız. Klavye ve ekran okuyucu için role="link" + Enter/Boşluk korunur.
    sekmeler.forEach((s, i) => {
        s.dataset.href = adresler[i];
        s.removeAttribute('href');
        s.setAttribute('role', 'link');
        s.setAttribute('tabindex', '0');
        s.setAttribute('draggable', 'false');
        s.addEventListener('keydown', e => {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); location.href = adresler[i]; }
        });
    });
    // Uzun basma menüsü, metin seçimi ve sürükle-bırak hiçbir tarayıcıda araya girmesin
    ['contextmenu', 'dragstart', 'selectstart'].forEach(t => hap.addEventListener(t, e => e.preventDefault()));
    hap.addEventListener('touchstart', e => { if (e.cancelable) e.preventDefault(); }, { passive: false });

    addEventListener('resize', () => { olc(); X.x = X.hedef = merkezler[aktif >= 0 ? aktif : 0]; ciz(); });
    // Geri tuşuyla önbellekten dönülünce göstergeyi yerine koy
    addEventListener('pageshow', e => { if (e.persisted) { basili = false; olc(); X.x = X.hedef = merkezler[baslangic]; S.x = S.hedef = 1; hap.classList.remove('kalkik'); ciz(); } });

    // ---------- Kırılma (yalnızca Chromium: backdrop-filter: url()) ----------
    const chromium = !!window.chrome && !/iPhone|iPad|iPod/.test(navigator.userAgent);
    if (!chromium || azHareket) return;

    const NS = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(NS, 'svg');
    svg.setAttribute('width', '0'); svg.setAttribute('height', '0');
    svg.setAttribute('aria-hidden', 'true');
    svg.style.position = 'absolute';
    document.body.appendChild(svg);

    // Yuvarlatılmış dikdörtgen için yer değiştirme haritası:
    // kenar bandında içerik dışa doğru bükülür, mercekte ortası hafif büyütür
    function harita(w, h, r, bant, buyutme) {
        const c = document.createElement('canvas');
        c.width = w; c.height = h;
        const ctx = c.getContext('2d');
        const img = ctx.createImageData(w, h);
        const yw = w / 2, yh = h / 2;
        for (let y = 0; y < h; y++) {
            for (let x = 0; x < w; x++) {
                const px = x + 0.5 - yw, py = y + 0.5 - yh;
                const qx = Math.abs(px) - (yw - r), qy = Math.abs(py) - (yh - r);
                const dx = Math.max(qx, 0), dy = Math.max(qy, 0);
                const d = Math.hypot(dx, dy) + Math.min(Math.max(qx, qy), 0) - r; // <0 içeride
                let nx = 0, ny = 0;
                const derin = -d;
                if (derin >= 0 && derin < bant) {
                    let gx, gy;
                    if (qx > 0 && qy > 0) { const l = Math.hypot(qx, qy) || 1; gx = qx / l; gy = qy / l; }
                    else if (qx > qy) { gx = 1; gy = 0; } else { gx = 0; gy = 1; }
                    const t = 1 - derin / bant;
                    const m = t * t * (3 - 2 * t);
                    nx = Math.sign(px) * gx * m;
                    ny = Math.sign(py) * gy * m;
                }
                // Merkeze doğru örnekleme = büyütme
                nx -= (px / yw) * buyutme;
                ny -= (py / yh) * buyutme;
                const i = (y * w + x) * 4;
                img.data[i] = 128 + Math.max(-1, Math.min(1, nx)) * 127;
                img.data[i + 1] = 128 + Math.max(-1, Math.min(1, ny)) * 127;
                img.data[i + 2] = 128;
                img.data[i + 3] = 255;
            }
        }
        ctx.putImageData(img, 0, 0);
        return c.toDataURL();
    }

    function filtre(id, w, h, r, bant, buyutme, guc) {
        let f = svg.querySelector('#' + id);
        if (!f) {
            f = document.createElementNS(NS, 'filter');
            f.id = id;
            f.setAttribute('filterUnits', 'userSpaceOnUse');
            f.setAttribute('primitiveUnits', 'userSpaceOnUse');
            f.setAttribute('color-interpolation-filters', 'sRGB');
            f.innerHTML = '<feImage result="h" preserveAspectRatio="none"/><feDisplacementMap in="SourceGraphic" in2="h" xChannelSelector="R" yChannelSelector="G"/>';
            svg.appendChild(f);
        }
        const im = f.querySelector('feImage'), dm = f.querySelector('feDisplacementMap');
        [f, im].forEach(el => { el.setAttribute('x', '0'); el.setAttribute('y', '0'); el.setAttribute('width', w); el.setAttribute('height', h); });
        im.setAttribute('href', harita(w, h, r, bant, buyutme));
        dm.setAttribute('scale', guc);
        return `url(#${id})`;
    }

    const arti = document.querySelector('.sekme-arti');
    function kirilmaKur() {
        const w = Math.round(hap.offsetWidth), h = Math.round(hap.offsetHeight);
        if (!w || !h) return; // masaüstünde çubuk gizli: boyut 0, harita çizilemez (pencere daralınca resize ile kurulur)
        hap.style.backdropFilter = `${filtre('kirilma-hap', w, h, h / 2, 16, 0, 34)} blur(3.5px) saturate(180%) brightness(1.03)`;
        hap.classList.add('kirilmali');
        const gw = Math.round(gosterge.offsetWidth), gh = Math.round(gosterge.offsetHeight);
        // Mercek: ölçek transform ile büyütüldüğü için harita dinlenme boyutunda çizilir
        gosterge.style.setProperty('--mercek', `${filtre('kirilma-mercek', gw, gh, gh / 2, 12, 0.09, 30)} saturate(170%)`);
        if (arti) {
            const a = Math.round(arti.offsetWidth);
            arti.style.backdropFilter = `${filtre('kirilma-arti', a, a, a / 2, 14, 0, 30)} blur(3.5px) saturate(180%) brightness(1.03)`;
            arti.classList.add('kirilmali');
        }
    }
    kirilmaKur();
    let bekle;
    addEventListener('resize', () => { clearTimeout(bekle); bekle = setTimeout(kirilmaKur, 150); });
})();
