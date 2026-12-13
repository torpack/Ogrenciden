// =====================================================================
// Tanıtımdaki telefon: sitedeki ilanlar arasından rastgele birini gösterir,
// 10 saniyede bir "blup" diye değiştirir.
// Animasyon alt menüdeki merceğin yay fiziğiyle aynı: önce damla gibi
// büzülüp kaybolur, sonra yeni ilan yaylanarak taşar, jöle gibi sallanıp oturur.
// =====================================================================
(function () {
    const kart = document.getElementById('donen-ilan');
    if (!kart) return;
    let havuz;
    try { havuz = JSON.parse(kart.dataset.ilanlar || '[]'); } catch (_) { havuz = []; }
    if (havuz.length < 2) return;

    const gorsel = kart.querySelector('.mini-ilan-gorsel');
    const baslik = kart.querySelector('.mini-ilan-baslik');
    const fiyat  = kart.querySelector('.mini-ilan-fiyat');
    const buton  = kart.querySelector('.mini-ilan-btn');
    const etiket = kart.querySelector('.mini-ilan-etiket');
    const sureEl = kart.querySelector('.mini-ilan-zaman');
    const yazilar = [baslik, fiyat];
    const azHareket = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const SURE = 10000;
    let sira = 0;

    // ---------- Yay (sekme.js ile aynı model) ----------
    const yay = (x, k, c) => ({ x, v: 0, hedef: x, k, c });
    function adim(y, dt) { y.v += (-y.k * (y.x - y.hedef) - y.c * y.v) * dt; y.x += y.v * dt; }
    const durdu = y => Math.abs(y.x - y.hedef) < 0.001 && Math.abs(y.v) < 0.01;

    // Görselin ölçeği (S) ve yazıların kayması (Y, px). Düşük sönüm = taşıp sallanır
    const S = yay(1, 300, 11);
    const Y = yay(0, 260, 15);
    let calisiyor = false, son = 0;

    function ciz() {
        // Hıza göre jöle: dikey/yatay ölçek ters yönde salınır, köşeler damla gibi yuvarlanır
        const j = Math.max(-0.08, Math.min(0.08, S.v * 0.012));
        const s = Math.max(0.02, S.x);   // sıfırın altına inip görseli ters çevirmesin
        gorsel.style.transform = `scale(${s * (1 - j)}, ${s * (1 + j)})`;
        gorsel.style.borderRadius = `${22 + Math.min(Math.abs(S.v) * 4, 60) + (1 - Math.min(S.x, 1)) * 120}px`;
        yazilar.forEach((el, i) => {
            el.style.transform = `translateY(${Y.x * (1 + i * 0.35)}px)`;
            el.style.opacity = String(Math.max(0, 1 - Math.abs(Y.x) / 18));
        });
    }
    function dongu(t) {
        const dt = Math.min((t - son) / 1000 || 0.016, 0.032);
        son = t;
        for (let i = 0; i < 4; i++) { adim(S, dt / 4); adim(Y, dt / 4); }
        ciz();
        if (durdu(S) && durdu(Y)) { S.x = S.hedef; Y.x = Y.hedef; S.v = Y.v = 0; ciz(); calisiyor = false; return; }
        requestAnimationFrame(dongu);
    }
    function baslat() {
        if (calisiyor) return;
        calisiyor = true; son = performance.now();
        requestAnimationFrame(dongu);
    }

    // ---------- Değiştirme ----------
    const bekle = ms => new Promise(r => setTimeout(r, ms));
    function yukle(url) {
        return new Promise(r => { const i = new Image(); i.onload = i.onerror = () => r(); i.src = url; });
    }
    function yaz(ilan) {
        gorsel.style.backgroundImage = `url("${ilan.u.replace(/"/g, '%22')}")`;
        baslik.textContent = ilan.b;
        fiyat.textContent = ilan.f;
        if (etiket) etiket.textContent = ilan.e;
        if (sureEl) sureEl.textContent = ilan.z;
        if (buton) buton.href = 'ilan.php?id=' + encodeURIComponent(ilan.id);
    }

    async function degistir() {
        sira = (sira + 1) % havuz.length;
        const ilan = havuz[sira];
        await yukle(ilan.u);                 // fotoğraf hazır olmadan animasyon başlamasın
        if (azHareket) { yaz(ilan); return; }

        // 1) Damla gibi büzül: önce hafifçe şişer (yay hedefi geride), sonra içine çöker
        S.hedef = 1.06; Y.hedef = -3; baslat();
        await bekle(120);
        S.k = 520; S.c = 30; S.hedef = 0.04; Y.hedef = 16;
        await bekle(230);

        // 2) Yeni ilan
        yaz(ilan);

        // 3) Blup: içeriden itilerek taşar, jöle gibi sallanıp oturur
        S.k = 300; S.c = 16; S.x = 0.04; S.v = 5; S.hedef = 1;
        Y.x = 16; Y.v = -40; Y.hedef = 0;
        baslat();
    }

    // Sekme gizliyken dönmesin; geri gelince sayaç baştan başlasın
    let zaman = setInterval(degistir, SURE);
    document.addEventListener('visibilitychange', () => {
        clearInterval(zaman);
        if (!document.hidden) zaman = setInterval(degistir, SURE);
    });
})();
