<?php
require __DIR__ . '/includes/init.php';

$tum_ilanlar = array_values(array_filter(ilanlar_tumu(), fn($i) => ($i['durum'] ?? 'aktif') === 'aktif'));

/* ---------- Filtreler (GET) ---------- */
$q        = trim((string)($_GET['q'] ?? ''));
$kategori = (string)($_GET['kategori'] ?? '');
$min      = (string)($_GET['min'] ?? '');
$max      = (string)($_GET['max'] ?? '');
$sira     = (string)($_GET['sira'] ?? 'yeni');

$alt      = (string)($_GET['alt'] ?? '');

if (!array_key_exists($kategori, KATEGORILER)) $kategori = '';
if (!$kategori || !isset(ALT_KATEGORILER[$kategori][$alt])) $alt = '';

$SIRALAMALAR = [
    'yeni'         => 'En yeni ilanlar',
    'eski'         => 'En eski ilanlar',
    'fiyat_artan'  => 'Fiyat: düşükten yükseğe',
    'fiyat_azalan' => 'Fiyat: yüksekten düşüğe',
];
if (!isset($SIRALAMALAR[$sira])) $sira = 'yeni';

// Kategori sayıları arama/fiyat filtresinden bağımsız, tüm aktif ilanlardan
$sayilar = kategori_sayilari($tum_ilanlar);

$ilanlar = array_filter($tum_ilanlar, function ($i) use ($q, $kategori, $alt, $min, $max) {
    if ($kategori && $i['kategori'] !== $kategori) return false;
    if ($alt && ($i['alt_kategori'] ?? '') !== $alt) return false;
    if ($q !== '' && !ilan_aramaya_uyar($i, $q)) return false;   // başlık, açıklama, kategori ve eş anlamlılar
    if (is_numeric($min) && $i['fiyat'] < (float)$min) return false;
    if (is_numeric($max) && $i['fiyat'] > (float)$max) return false;
    return true;
});

usort($ilanlar, match ($sira) {
    'eski'         => fn($a, $b) => strcmp($a['olusturma'], $b['olusturma']),
    'fiyat_artan'  => fn($a, $b) => $a['fiyat'] <=> $b['fiyat'],
    'fiyat_azalan' => fn($a, $b) => $b['fiyat'] <=> $a['fiyat'],
    default        => fn($a, $b) => strcmp($b['olusturma'], $a['olusturma']),
});

$filtre_var = $q !== '' || $kategori || $alt || $min !== '' || $max !== '';
$baslik = $alt ? alt_kategori_adi($kategori, $alt) : ($kategori ? kategori_adi($kategori) : 'Tüm İlanlar');

// Kategori ağacı: ilanı olan kategoriler ve alt kategoriler, sayılarıyla
$agac = kategori_agaci($tum_ilanlar);

// Filtresiz ilk açılışta kaydırmalı tanıtım gösterilir; arama/filtre/sıralama varsa doğrudan ilanlar
$acilis = !$filtre_var && !isset($_GET['sira']) && !isset($_GET['tum']);

if ($acilis) {
    // Tanıtım sahnesi gerçek veriyle oynar: son ilanların kapakları, gerçek bir AI değerlendirmesi, sayılar
    $yeniden_eskiye = $tum_ilanlar;
    usort($yeniden_eskiye, fn($a, $b) => strcmp($b['olusturma'], $a['olusturma']));
    $gorselli = array_values(array_filter($yeniden_eskiye, fn($i) => !empty($i['gorseller'])));

    $sahne_ilanlar = array_map(fn($i) => [
        'u' => gorsel_url($i['id'], $i['gorseller'][0]),
        'b' => $i['baslik'],
        'f' => fiyat_goster($i),
    ], array_slice($gorselli, 0, 6));
    $sahne_kategoriler = [];
    foreach (KATEGORILER as $anahtar => $isim) {
        $sahne_kategoriler[] = ['ad' => $isim, 'kisa' => explode(' ', $isim)[0], 'sayi' => $sayilar[$anahtar]];
    }

    // Telefondaki örnek ilan: tüm görselli ilanlardan rastgele; 10 sn'de bir JS ile değişir (assets/js/donen-ilan.js)
    $donen_havuz = $gorselli;
    shuffle($donen_havuz);
    $donen_havuz = array_slice($donen_havuz, 0, 40);
    $ornek_ilan  = $donen_havuz[0] ?? null;
    $donen_json  = array_map(fn($i) => [
        'id' => $i['id'],
        'u'  => gorsel_url($i['id'], $i['gorseller'][0]),
        'b'  => $i['baslik'],
        'f'  => fiyat_goster($i),
        'e'  => yeni_ilan_mi($i) ? 'Yeni ilan' : kategori_yolu($i, ' · '),
        'z'  => gecen_sure($i['olusturma']),
    ], $donen_havuz);

    $ai_ilan = null;
    foreach ($yeniden_eskiye as $i) {
        if (($i['ai']['durum'] ?? '') === 'hazir') { $ai_ilan = $i; break; }
    }
    $ai_puan = $ai_ilan
        ? ['durum' => (int)$ai_ilan['ai']['durum_puani'], 'fiyat' => (int)$ai_ilan['ai']['fiyat_puani'], 'al' => (int)$ai_ilan['ai']['alinabilirlik_puani']]
        : ['durum' => 4, 'fiyat' => 5, 'al' => 4];

    $sahne = [
        'ilanlar'     => $sahne_ilanlar,
        'kategoriler' => $sahne_kategoriler,
    ];
    $tam_genislik   = true;
    $ek_scriptler   = ['assets/js/cam.js', 'assets/js/tanitim.js', 'assets/js/donen-ilan.js'];
}

$sayfa_basligi = $acilis ? 'Kampüsün ikinci el pazarı' : $baslik;
require __DIR__ . '/includes/header.php';

/** Bir yıldız dizisi (JS ile doldurulacak boş yıldızlar) */
$bos_yildiz = fn() => '<span class="yildizlar">' . str_repeat('<span class="yildiz">★</span>', 5) . '</span>';
?>

<?php if ($acilis): ?>
<noscript><style>
    .tanitim { height: auto; } .tanitim-sahne { position: relative; height: auto; padding: 7rem 0 4rem; }
    .tanitim canvas, .mercek-icerik, .kaydir-ipucu { display: none; }
    .sahne-metin { position: relative; display: grid; gap: 4rem; }
    .adim-metin, .adim-metin.acilis { position: relative; opacity: 1; left: auto; top: auto; transform: none; width: auto; margin: 0 auto; max-width: 760px; text-align: center; }
    .belir { opacity: 1; transform: none; }
</style></noscript>

<section class="tanitim" id="tanitim" data-sahne="<?= e(json_encode($sahne, JSON_UNESCAPED_UNICODE)) ?>">
    <div class="tanitim-sahne">
        <canvas id="tanitim-zemin" aria-hidden="true"></canvas>
        <canvas id="tanitim-cam" aria-hidden="true"></canvas>
        <div class="cam-yedek" id="cam-yedek" aria-hidden="true"></div>

        <!-- Cam merceğin içindeki arayüz: adım 1 ilan, 2 yapay zekâ, 3 güven -->
        <div class="mercek-icerik" id="mercek-icerik" aria-hidden="true">
            <div class="mercek-katman" data-adim="1">
                <div class="mini-ilan" id="donen-ilan" data-ilanlar="<?= e(json_encode($donen_json ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>">
                    <div class="mini-ilan-ust"><span class="mini-ilan-etiket"><?= e($ornek_ilan ? (yeni_ilan_mi($ornek_ilan) ? 'Yeni ilan' : kategori_yolu($ornek_ilan, ' · ')) : 'Yeni ilan') ?></span><span class="mini-ilan-zaman"><?= e($ornek_ilan ? gecen_sure($ornek_ilan['olusturma']) : 'Az önce') ?></span></div>
                    <div class="mini-ilan-gorsel"<?php if ($ornek_ilan): ?> style="background-image:url('<?= e(gorsel_url($ornek_ilan['id'], $ornek_ilan['gorseller'][0])) ?>')"<?php endif; ?>></div>
                    <div class="mini-ilan-baslik"><?= e($ornek_ilan['baslik'] ?? 'Calculus, 8. baskı') ?></div>
                    <div class="mini-ilan-fiyat"><?= e($ornek_ilan ? fiyat_goster($ornek_ilan) : '350 ₺') ?></div>
                    <span class="mini-ilan-yayinda">Yayında</span>
                    <a class="mini-ilan-btn" tabindex="-1" href="<?= $ornek_ilan ? 'ilan.php?id=' . e($ornek_ilan['id']) : 'index.php?tum=1' ?>">İlanı gör</a>
                </div>
            </div>
            <div class="mercek-katman mini-ai" data-adim="2">
                <h4>AI değerlendirmesi</h4>
                <div class="mini-ai-satir" data-puan="<?= $ai_puan['durum'] ?>"><span>Ürün durumu</span><?= $bos_yildiz() ?></div>
                <div class="mini-ai-satir" data-puan="<?= $ai_puan['fiyat'] ?>"><span>Fiyat / piyasa</span><?= $bos_yildiz() ?></div>
                <div class="mini-ai-satir" data-puan="<?= $ai_puan['al'] ?>"><span>Alınabilirlik</span><?= $bos_yildiz() ?></div>
                <div class="mini-ai-urun"><?= $ai_ilan ? '“' . e($ai_ilan['baslik']) . '” ilanından' : 'Örnek değerlendirme' ?></div>
            </div>
            <div class="mercek-katman mini-guven" data-adim="3">
                <strong><?= count($tum_ilanlar) ?></strong>
                <span>ilan şu an yayında</span>
                <span class="yildizlar"><?= str_repeat('<span class="yildiz dolu">★</span>', 5) ?></span>
            </div>
        </div>

        <div class="sahne-metin">
            <div class="adim-metin acilis">
                <span class="adim-etiket"><?= e(SITE_ADI) ?></span>
                <h1>Kampüsün ikinci el pazarı.</h1>
                <p>Kitabından laptopuna, öğrenciden öğrenciye. Yapay zekâ destekli, güvenli ve tamamen ücretsiz.</p>
                <div class="acilis-butonlar">
                    <a href="#ilanlar" class="btn btn-altin btn-buyuk">İlanlara göz at</a>
                    <a href="ilan-olustur.php" class="btn btn-cam btn-buyuk">İlan ver</a>
                </div>
            </div>
            <div class="adim-metin">
                <span class="adim-etiket">01 · İlan ver</span>
                <h2>Fotoğrafını çek.<br>Fiyatını yaz.<br>Yayında.</h2>
                <p>Bir dakikadan kısa sürer. Beş fotoğrafa kadar yükle, kategori seç; ilanın kampüsteki herkesin önünde.</p>
            </div>
            <div class="adim-metin">
                <span class="adim-etiket">02 · Yapay zekâ</span>
                <h2>Her ilanı yapay zekâ inceler.</h2>
                <p>Fotoğraflara ve açıklamaya bakar; ürünün durumunu, fiyatın piyasadaki yerini ve alınmaya değer olup olmadığını yıldızlarla söyler.</p>
            </div>
            <div class="adim-metin">
                <span class="adim-etiket">03 · Güven</span>
                <h2>Satıcını tanı.<br>Güvenle buluş.</h2>
                <p>Satıcı puanları herkese açık. Şikayet alan ya da düşük puanlı hesapların ilanları yayına girmeden önce yöneticiden geçer.</p>
            </div>
        </div>

        <div class="kaydir-ipucu" id="kaydir-ipucu" aria-hidden="true"><i></i>Kaydır</div>
    </div>
</section>

<section class="vitrin">
    <div class="kap">
        <header class="vitrin-baslik belir">
            <h2>Kampüste alışverişin en sade hâli.</h2>
            <p>Komisyon yok, kargo yok, sürpriz yok. Sadece öğrenciler, sadece kampüs.</p>
        </header>
        <div class="bento">
            <article class="bento-kart belir">
                <h3>İlan vermek ücretsiz. Her zaman.</h3>
                <p>Sınırsız ilan, beş fotoğrafa kadar galeri. Satış olunca da senden bir şey kesilmez.</p>
                <div class="bento-buyuk">0 ₺</div>
            </article>
            <article class="bento-kart bento-koyu belir">
                <h3>Yapay zekâ görüşü.</h3>
                <p>Her ilanın altında tarafsız bir değerlendirme.</p>
                <div class="bento-yildiz">
                    <div><span>Durum</span><?= yildiz_html((float)$ai_puan['durum']) ?></div>
                    <div><span>Fiyat</span><?= yildiz_html((float)$ai_puan['fiyat']) ?></div>
                    <div><span>Alınabilirlik</span><?= yildiz_html((float)$ai_puan['al']) ?></div>
                </div>
            </article>
            <article class="bento-kart belir">
                <h3>Puanlar herkese açık.</h3>
                <p>Satıcıyı alışverişten önce tanı; deneyimini sonra sen de paylaş.</p>
                <div class="bento-isaret"><?= yildiz_html(5.0) ?></div>
            </article>
            <article class="bento-kart belir">
                <h3>Üç adımda elden ele.</h3>
                <p>İlanı bul, satıcıyla kampüste buluş, ürünü görerek al.</p>
                <div class="bento-adimlar"><span>Bul</span><span>Buluş</span><span>Al</span></div>
            </article>
        </div>
    </div>
</section>

<div class="kap ilanlar-bolum" id="ilanlar">
    <header class="kategori-vitrin-ust belir">
        <div>
            <span class="ust-etiket">Kampüste şimdi</span>
            <h2 class="sonuc-baslik">Ne arıyorsun?</h2>
            <p class="sonuc-ozet"><strong><?= count($tum_ilanlar) ?></strong> ilan, <strong><?= count($agac) ?></strong> kategoride</p>
        </div>
        <a href="index.php?tum=1" class="btn btn-cam">Tüm ilanlar <span aria-hidden="true">→</span></a>
    </header>

    <?php if (!$agac): ?>
        <div class="bos-durum">
            <div class="bos-ikon">◇</div>
            <h2>Henüz ilan yok</h2>
            <p>Kampüsteki ilk ilanı sen ver.</p>
            <a href="ilan-olustur.php" class="btn btn-altin">İlan Ver</a>
        </div>
    <?php else: ?>
        <div class="kategori-vitrin">
            <?php foreach ($agac as $kat => $veri): ?>
                <article class="kategori-kutu belir">
                    <a class="kategori-kutu-ust" href="index.php?kategori=<?= e($kat) ?>">
                        <span class="kategori-kutu-ikon"><?= kategori_ikon($kat) ?></span>
                        <span class="kategori-kutu-baslik">
                            <strong><?= e(kategori_adi($kat)) ?></strong>
                            <span><?= $veri['toplam'] ?> ilan</span>
                        </span>
                        <span class="kategori-kutu-ok" aria-hidden="true">›</span>
                    </a>
                    <ul class="kategori-kutu-altlar">
                        <?php foreach ($veri['altlar'] as $alt_anahtar => $adet): ?>
                            <li>
                                <a href="index.php?kategori=<?= e($kat) ?><?= $alt_anahtar !== '' ? '&amp;alt=' . e($alt_anahtar) : '' ?>">
                                    <span class="kategori-alt-ikon"><?= kategori_ikon($kat, $alt_anahtar) ?></span>
                                    <span class="kategori-yol"><span><?= e(kategori_adi($kat)) ?></span> → <?= e($alt_anahtar !== '' ? alt_kategori_adi($kat, $alt_anahtar) : 'Diğer') ?></span>
                                    <span class="sayi"><?= $adet ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php else: ?>
<nav class="kirinti" aria-label="Konum">
    <a href="index.php">Ana Sayfa</a><span>›</span>
    <a href="index.php?tum=1">İlanlar</a>
    <?php if ($kategori && $alt): ?>
        <span>›</span><a href="index.php?kategori=<?= e($kategori) ?>"><?= e(kategori_adi($kategori)) ?></a>
        <span>›</span><span><?= e(alt_kategori_adi($kategori, $alt)) ?></span>
    <?php elseif ($kategori): ?><span>›</span><span><?= e(kategori_adi($kategori)) ?></span><?php endif; ?>
</nav>

<!-- Mobil: yatay kaydırılan kategori çipleri (seçili kategoride alt kategoriler) -->
<nav class="mobil-kategoriler" aria-label="Kategoriler">
    <?php if ($kategori): ?>
        <a href="<?= e(url_ile(['kategori' => null, 'alt' => null, 'tum' => 1])) ?>" class="cip cip-geri"><i class="ph-light ph-x" aria-hidden="true"></i><?= e(kategori_adi($kategori)) ?></a>
        <a href="<?= e(url_ile(['alt' => null])) ?>" class="cip<?= !$alt ? ' aktif' : '' ?>">Tümü <span><?= $sayilar[$kategori] ?></span></a>
        <?php foreach (ALT_KATEGORILER[$kategori] as $alt_anahtar => $alt_isim): $n = $agac[$kategori]['altlar'][$alt_anahtar] ?? 0; if (!$n && $alt !== $alt_anahtar) continue; ?>
            <a href="<?= e(url_ile(['alt' => $alt_anahtar])) ?>" class="cip<?= $alt === $alt_anahtar ? ' aktif' : '' ?>"><?= kategori_ikon($kategori, $alt_anahtar) ?><?= e($alt_isim) ?> <span><?= $n ?></span></a>
        <?php endforeach; ?>
    <?php else: ?>
        <a href="<?= e(url_ile(['kategori' => null, 'alt' => null])) ?>" class="cip aktif">Tümü <span><?= count($tum_ilanlar) ?></span></a>
        <?php foreach (KATEGORILER as $anahtar => $isim): ?>
            <a href="<?= e(url_ile(['kategori' => $anahtar, 'alt' => null])) ?>" class="cip"><?= kategori_ikon($anahtar) ?><?= e($isim) ?> <span><?= $sayilar[$anahtar] ?></span></a>
        <?php endforeach; ?>
    <?php endif; ?>
</nav>

<div class="duzen">
    <!-- Kenar çubuğu -->
    <aside class="kenar" id="kenar" aria-label="Filtreler">
        <div class="kenar-ust"><strong>Filtreler</strong><button type="button" class="kenar-kapat" data-filtre-kapat aria-label="Kapat"><i class="ph-light ph-x" aria-hidden="true"></i></button></div>
        <section class="panel">
            <h3 class="panel-baslik">Kategoriler</h3>
            <ul class="kategori-listesi">
                <li>
                    <a href="<?= e(url_ile(['kategori' => null, 'alt' => null, 'tum' => 1])) ?>" class="<?= !$kategori ? 'aktif' : '' ?>">
                        <span>Tüm İlanlar</span><span class="sayi"><?= count($tum_ilanlar) ?></span>
                    </a>
                </li>
                <?php foreach (KATEGORILER as $anahtar => $isim): ?>
                    <li>
                        <a href="<?= e(url_ile(['kategori' => $anahtar, 'alt' => null])) ?>" class="<?= $kategori === $anahtar && !$alt ? 'aktif' : '' ?>">
                            <span class="kat-ad"><?= kategori_ikon($anahtar) ?><?= e($isim) ?></span><span class="sayi"><?= $sayilar[$anahtar] ?></span>
                        </a>
                        <?php if ($kategori === $anahtar): ?>
                            <ul class="alt-kategori-listesi">
                                <?php foreach (ALT_KATEGORILER[$anahtar] as $alt_anahtar => $alt_isim): ?>
                                    <li>
                                        <a href="<?= e(url_ile(['kategori' => $anahtar, 'alt' => $alt_anahtar])) ?>" class="<?= $alt === $alt_anahtar ? 'aktif' : '' ?>">
                                            <span class="kat-ad"><?= kategori_ikon($anahtar, $alt_anahtar) ?><?= e($alt_isim) ?></span><span class="sayi"><?= $agac[$anahtar]['altlar'][$alt_anahtar] ?? 0 ?></span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>

        <section class="panel">
            <h3 class="panel-baslik">Fiyat</h3>
            <form method="get" class="fiyat-filtre">
                <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
                <?php if ($kategori): ?><input type="hidden" name="kategori" value="<?= e($kategori) ?>"><?php endif; ?>
                <?php if ($alt): ?><input type="hidden" name="alt" value="<?= e($alt) ?>"><?php endif; ?>
                <input type="hidden" name="sira" value="<?= e($sira) ?>">
                <div class="fiyat-araligi">
                    <input type="number" name="min" min="0" placeholder="En az ₺" value="<?= e($min) ?>">
                    <span>–</span>
                    <input type="number" name="max" min="0" placeholder="En çok ₺" value="<?= e($max) ?>">
                </div>
                <button type="submit" class="btn btn-koyu btn-tam">Uygula</button>
            </form>
            <?php if ($filtre_var): ?>
                <a href="index.php?tum=1" class="filtre-temizle">Tüm filtreleri temizle</a>
            <?php endif; ?>
        </section>

        <!-- localStorage'dan doldurulur (assets/js/app.js) -->
        <section class="panel" id="son-gezilenler" hidden>
            <h3 class="panel-baslik">Son Gezdiğiniz İlanlar</h3>
            <ul class="son-gezilen-listesi"></ul>
        </section>
    </aside>

    <!-- Sonuçlar -->
    <section class="sonuclar">
        <div class="sonuc-ust">
            <div>
                <span class="ust-etiket"><?= $alt ? e(kategori_adi($kategori)) : 'İlanlar' ?></span>
                <h1 class="sonuc-baslik"><?= e($baslik) ?></h1>
                <p class="sonuc-ozet">
                    <?php if ($q !== ''): ?>“<?= e($q) ?>” araması için <?php endif; ?>
                    <strong><?= count($ilanlar) ?></strong> ilan bulundu
                </p>
            </div>
            <div class="sonuc-araclar">
                <button type="button" class="filtre-ac" data-filtre-ac aria-controls="kenar"><i class="ph-light ph-sliders-horizontal" aria-hidden="true"></i>Filtrele<?php if ($min !== '' || $max !== ''): ?><span class="filtre-nokta"></span><?php endif; ?></button>
                <form method="get" class="sirala">
                    <?php foreach (['q' => $q, 'kategori' => $kategori, 'alt' => $alt, 'min' => $min, 'max' => $max] as $ad => $deger): ?>
                        <?php if ($deger !== ''): ?><input type="hidden" name="<?= $ad ?>" value="<?= e($deger) ?>"><?php endif; ?>
                    <?php endforeach; ?>
                    <label for="sira" class="gizli">Sıralama</label>
                    <select name="sira" id="sira" onchange="this.form.submit()">
                        <?php foreach ($SIRALAMALAR as $deger => $isim): ?>
                            <option value="<?= $deger ?>" <?= $sira === $deger ? 'selected' : '' ?>><?= e($isim) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button type="submit" class="btn btn-koyu">Sırala</button></noscript>
                </form>
                <div class="gorunum-sec" role="group" aria-label="Görünüm">
                    <button type="button" data-gorunum="galeri" title="Galeri görünümü" aria-label="Galeri görünümü">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/></svg>
                    </button>
                    <button type="button" data-gorunum="liste" title="Liste görünümü" aria-label="Liste görünümü">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <?php if (!$ilanlar): ?>
            <div class="bos-durum">
                <div class="bos-ikon">◇</div>
                <h2><?= $filtre_var ? 'Aramanıza uygun ilan bulunamadı' : 'Henüz ilan yok' ?></h2>
                <p><?= $filtre_var ? 'Filtreleri değiştirip tekrar deneyin.' : 'Kampüsteki ilk ilanı sen ver.' ?></p>
                <a href="<?= $filtre_var ? 'index.php?tum=1' : 'ilan-olustur.php' ?>" class="btn btn-altin">
                    <?= $filtre_var ? 'Filtreleri Temizle' : 'İlan Ver' ?>
                </a>
            </div>
        <?php else: ?>
            <div class="liste-baslik" aria-hidden="true">
                <span></span><span>İlan Başlığı</span><span>Fiyat</span><span>İlan Tarihi</span>
            </div>
            <div class="ilan-listesi gorunum-galeri" id="ilan-listesi">
                <?php foreach ($ilanlar as $ilan): ?>
                    <?php require __DIR__ . '/includes/ilan-kart.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
