<?php
require __DIR__ . '/includes/init.php';

$ilan = ilan_getir((string)($_GET['id'] ?? ''));
$ben  = mevcut_kullanici();

// Yayında ve satılmış ilanı herkes görür; onay bekleyen / kaldırılmış ilanı sadece sahibi ve yöneticiler
$yayinda = ($ilan['durum'] ?? 'aktif') === 'aktif';
$satildi = ($ilan['durum'] ?? 'aktif') === 'satildi';
if ($ilan && !ilan_herkese_acik($ilan) && !admin_mi($ben) && ($ben['id'] ?? null) !== $ilan['sahip_id']) {
    $ilan = null;
}

if (!$ilan) {
    http_response_code(404);
    $sayfa_basligi = 'İlan bulunamadı';
    require __DIR__ . '/includes/header.php';
    ?>
    <div class="bos-durum" id="ilan-yok" data-id="<?= e(gecerli_id((string)($_GET['id'] ?? '')) ? $_GET['id'] : '') ?>">
        <div class="bos-ikon">◇</div>
        <h2>İlan bulunamadı</h2>
        <p>Bu ilan kaldırılmış ya da hiç var olmamış olabilir.</p>
        <a href="index.php" class="btn btn-altin">İlanlara Dön</a>
    </div>
    <?php
    require __DIR__ . '/includes/footer.php';
    exit;
}

$sahip       = kullanici_bul_id($ilan['sahip_id']);
$benim       = $ben && $ben['id'] === $ilan['sahip_id'];

/* ---------- Şikayet gönderme ---------- */
$sikayet_hatasi = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['islem'] ?? '') === 'sikayet') {
    csrf_dogrula();
    $neden    = (string)($_POST['neden'] ?? '');
    $aciklama = trim((string)($_POST['aciklama'] ?? ''));
    if (!$ben) {
        yonlendir('giris.php?donus=' . urlencode('/ilan.php?id=' . $ilan['id']));
    } elseif ($benim) {
        $sikayet_hatasi = 'Kendi ilanınızı şikayet edemezsiniz.';
    } elseif (!isset(SIKAYET_NEDENLERI[$neden])) {
        $sikayet_hatasi = 'Lütfen bir şikayet nedeni seçin.';
    } elseif ($neden === 'diger' && mb_strlen($aciklama) < 10) {
        $sikayet_hatasi = '"Diğer" için lütfen kısa bir açıklama yazın (en az 10 karakter).';
    } elseif (sikayet_var_mi($ilan['id'], $ben['id'])) {
        $sikayet_hatasi = 'Bu ilanı zaten şikayet ettiniz; yönetici inceleyecek.';
    } else {
        sikayet_ekle($ilan, $ben['id'], $neden, $aciklama);
        flash('basari', 'Şikayetiniz alındı. Yöneticiler en kısa sürede inceleyecek.');
        yonlendir('ilan.php?id=' . $ilan['id']);
    }
}
$sikayet_etti = $ben && !$benim && sikayet_var_mi($ilan['id'], $ben['id']);
$satici_puan  = satici_puani($ilan['sahip_id']);
$gorseller   = $ilan['gorseller'] ?? [];
$sahip_ilan  = count(array_filter(ilanlar_sahibe_gore($ilan['sahip_id']), fn($i) => ($i['durum'] ?? 'aktif') === 'aktif'));
$favori_say  = favori_sayisi($ilan['id']);
$favoride    = favori_mi($ben, $ilan['id']);

$sayfa_basligi   = $ilan['baslik'];
$sekmeleri_gizle = true;   // mobilde alt sekmeler yerine fiyat + mesaj çubuğu
$geri_url        = 'index.php?kategori=' . $ilan['kategori'];
require __DIR__ . '/includes/header.php';
?>

<nav class="kirinti" aria-label="Konum">
    <a href="index.php">Ana Sayfa</a><span>›</span>
    <a href="index.php?kategori=<?= e($ilan['kategori']) ?>"><?= e(kategori_adi($ilan['kategori'])) ?></a><span>›</span>
    <?php if (alt_kategori_adi($ilan['kategori'], $ilan['alt_kategori'] ?? '') !== ''): ?>
        <a href="index.php?kategori=<?= e($ilan['kategori']) ?>&amp;alt=<?= e($ilan['alt_kategori']) ?>"><?= e(alt_kategori_adi($ilan['kategori'], $ilan['alt_kategori'])) ?></a><span>›</span>
    <?php endif; ?>
    <span><?= e($ilan['baslik']) ?></span>
</nav>

<!-- data-* alanları "son gezilenler" için localStorage'a yazılır -->
<article class="detay"
         id="ilan-detay"
         data-id="<?= e($ilan['id']) ?>"
         data-baslik="<?= e($ilan['baslik']) ?>"
         data-fiyat="<?= e(fiyat_goster($ilan)) ?>"
         data-kapak="<?= $gorseller ? e(gorsel_url($ilan['id'], $gorseller[0])) : '' ?>">

    <header class="detay-ust">
        <div>
            <span class="ust-etiket"><?= e(kategori_yolu($ilan)) ?></span>
            <h1><?= e($ilan['baslik']) ?></h1>
        </div>
        <div class="detay-ust-sag">
            <?php if ($benim): ?><span class="rozet rozet-altin">Sizin ilanınız</span><?php endif; ?>
            <?php if (!$benim && ($yayinda || $favoride)): ?>
                <form method="post" action="favori.php" class="favori-form">
                    <?= csrf_alan() ?>
                    <input type="hidden" name="id" value="<?= e($ilan['id']) ?>">
                    <input type="hidden" name="donus" value="ilan">
                    <button type="submit" class="favori-btn<?= $favoride ? ' favoride' : '' ?>" aria-pressed="<?= $favoride ? 'true' : 'false' ?>">
                        <i class="ph-light ph-heart" aria-hidden="true"></i><i class="ph-fill ph-heart" aria-hidden="true"></i>
                        <span class="favori-yazi"><?= $favoride ? 'Favorilerde' : 'Favorilere ekle' ?></span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </header>
    <?php if ($satildi): ?>
        <div class="satildi-serit">
            <i class="ph-light ph-seal-check" aria-hidden="true"></i>
            <div><strong>Bu ürün satıldı.</strong> <?= !empty($ilan['satis_tarihi']) ? e(gecen_sure($ilan['satis_tarihi'])) . ' satıldı olarak işaretlendi.' : '' ?>
            <?php if (!$benim): ?><a href="index.php?kategori=<?= e($ilan['kategori']) ?>">Benzer ilanlara göz at →</a><?php endif; ?></div>
        </div>
    <?php endif; ?>
    <?php if (($ilan['durum'] ?? 'aktif') === 'onay_bekliyor'): ?>
        <div class="bildirim bildirim-uyari detay-uyari">Bu ilan yönetici onayı bekliyor. Onaylanınca yayına girecek; şu an sadece siz ve yöneticiler görebilir.</div>
    <?php elseif (!$yayinda && !$satildi): ?>
        <div class="bildirim bildirim-uyari detay-uyari">Bu ilan yayından kaldırıldı; sadece ilan sahibi ve yöneticiler görebilir.</div>
    <?php endif; ?>
    <?php if (admin_mi($ben)): ?>
        <div class="admin-serit">
            <span>Yönetici işlemleri</span>
            <div class="admin-serit-islem">
                <?php if (ai_aktif()): ?>
                    <?php $ai_surer = ai_suruyor($ilan); ?>
                    <form method="post" action="admin.php">
                        <?= csrf_alan() ?>
                        <input type="hidden" name="islem" value="ai_yeniden">
                        <input type="hidden" name="id" value="<?= e($ilan['id']) ?>">
                        <input type="hidden" name="donus" value="ilan">
                        <button type="submit" class="btn-mini"<?= $ai_surer ? ' disabled' : '' ?>>
                            <span class="ai-isaret">✦</span>
                            <?= $ai_surer ? 'AI inceliyor…' : (isset($ilan['ai']) ? 'AI incelemesini yenile' : 'AI incelemesi yap') ?>
                        </button>
                    </form>
                <?php endif; ?>
                <a href="admin.php?b=ilanlar&q=<?= e($ilan['id']) ?>" class="btn-mini">Bu ilanı panelde yönet →</a>
            </div>
        </div>
        <?php if (($ilan['inceleme']['durum'] ?? '') === 'acik'): ?>
            <div class="bildirim bildirim-uyari detay-uyari ai-uyari-ilan">
                <strong>AI uyarısı:</strong> <?= e(implode(' · ', $ilan['inceleme']['nedenler'])) ?>
                <a href="admin.php?b=inceleme">AI Uyarıları'nda incele →</a>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="detay-izgara">
        <!-- Mobil galeri: parmakla kaydırılır -->
        <?php if ($gorseller): ?>
            <div class="galeri-kaydir" id="galeri-kaydir">
                <div class="galeri-serit">
                    <?php foreach ($gorseller as $i => $g): ?>
                        <img src="<?= e(gorsel_url($ilan['id'], $g)) ?>" alt="<?= e($ilan['baslik']) ?> – görsel <?= $i + 1 ?>"<?= $i ? ' loading="lazy"' : '' ?>>
                    <?php endforeach; ?>
                </div>
                <?php if (count($gorseller) > 1): ?>
                    <div class="galeri-noktalar" aria-hidden="true"><?php foreach ($gorseller as $i => $g): ?><span<?= $i === 0 ? ' class="aktif"' : '' ?>></span><?php endforeach; ?></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Galeri -->
        <div class="galeri">
            <div class="galeri-ana">
                <?php if ($gorseller): ?>
                    <img id="galeri-ana" src="<?= e(gorsel_url($ilan['id'], $gorseller[0])) ?>" alt="<?= e($ilan['baslik']) ?>">
                    <?php if (count($gorseller) > 1): ?>
                        <span class="galeri-sayac"><span id="galeri-no">1</span> / <?= count($gorseller) ?></span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="gorsel-yok gorsel-yok-buyuk">
                        <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m21 17-5-5-9 8"/></svg>
                        Bu ilana görsel eklenmemiş
                    </span>
                <?php endif; ?>
            </div>
            <?php if (count($gorseller) > 1): ?>
                <div class="galeri-kucukler">
                    <?php foreach ($gorseller as $i => $g): ?>
                        <button type="button" class="galeri-kucuk<?= $i === 0 ? ' secili' : '' ?>"
                                data-src="<?= e(gorsel_url($ilan['id'], $g)) ?>" data-no="<?= $i + 1 ?>"
                                aria-label="Görsel <?= $i + 1 ?>">
                            <img src="<?= e(gorsel_url($ilan['id'], $g)) ?>" alt="" loading="lazy">
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- İlan bilgileri -->
        <div class="detay-bilgi">
            <div class="detay-fiyat"><?= e(fiyat_goster($ilan)) ?></div>
            <dl class="bilgi-tablo">
                <div><dt>İlan No</dt><dd class="ilan-no"><?= e($ilan['id']) ?></dd></div>
                <div><dt>İlan Tarihi</dt><dd><?= e(tarih_bicim($ilan['olusturma'])) ?></dd></div>
                <?php if (!empty($ilan['guncelleme'])): ?>
                    <div><dt>Güncellendi</dt><dd><?= e(gecen_sure($ilan['guncelleme'])) ?></dd></div>
                <?php endif; ?>
                <div><dt>Kategori</dt><dd><?= e(kategori_yolu($ilan)) ?></dd></div>
                <div><dt>Görsel</dt><dd><?= count($gorseller) ?: 'Yok' ?></dd></div>
                <div><dt>Durum</dt><dd><?php if ($yayinda): ?><span class="durum-nokta"></span>Yayında<?php else: ?><?= e(ILAN_DURUMLARI[$ilan['durum'] ?? 'aktif'] ?? '') ?><?php endif; ?></dd></div>
                <div id="favori-satir"<?= $favori_say ? '' : ' hidden' ?>><dt>Favori</dt><dd><span id="favori-sayi"><?= $favori_say ?></span> kişi</dd></div>
            </dl>
            <?php $ai = $ilan['ai'] ?? null; ?>
            <?php if (($ai['durum'] ?? '') === 'hazir'): ?>
                <a href="#ai" class="ai-mini">
                    <span class="ai-mini-baslik"><span class="ai-isaret">✦</span> AI Değerlendirmesi</span>
                    <?php foreach (['Durum' => 'durum_puani', 'Fiyat' => 'fiyat_puani', 'Alınabilirlik' => 'alinabilirlik_puani'] as $et => $al): ?>
                        <span class="ai-mini-satir"><span><?= $et ?></span><span class="yildizlar"><?= str_repeat('<span class="yildiz dolu">★</span>', (int)$ai[$al]) . str_repeat('<span class="yildiz">★</span>', 5 - (int)$ai[$al]) ?></span></span>
                    <?php endforeach; ?>
                </a>
            <?php elseif (in_array($ai['durum'] ?? '', ['bekliyor', 'calisiyor'], true)): ?>
                <a href="#ai" class="ai-mini ai-mini-bekliyor"><span class="ai-donen ai-donen-kucuk"></span> AI değerlendirmesi hazırlanıyor…</a>
            <?php endif; ?>
        </div>

        <!-- Satıcı -->
        <aside class="satici-kart">
            <div class="satici-ust">
                <span class="avatar"><?= e(bas_harfler($sahip['ad'] ?? '?')) ?></span>
                <div>
                    <div class="satici-ad"><?= e($sahip['ad'] ?? 'Bilinmeyen kullanıcı') ?></div>
                    <?php if ($sahip): ?>
                        <div class="satici-alt">Üyelik: <?= e(tarih_bicim($sahip['olusturma'])) ?></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="satici-istatistik">
                <span class="satici-puan">
                    <?php if ($satici_puan['sayi']): ?>
                        <?= yildiz_html($satici_puan['ortalama']) ?>
                        <strong><?= e(number_format($satici_puan['ortalama'], 1, ',', '')) ?></strong>
                        <span class="soluk">(<?= $satici_puan['sayi'] ?> değerlendirme)</span>
                    <?php else: ?>
                        <span class="soluk">Henüz değerlendirme yok</span>
                    <?php endif; ?>
                </span>
                <span><strong><?= $sahip_ilan ?></strong> aktif ilan</span>
            </div>
            <?php if ($sahip && !$benim && $yayinda): ?>
                <?php $mesaj_url = 'mesajlar.php?ilan=' . $ilan['id']; ?>
                <a href="<?= e($ben ? $mesaj_url : 'giris.php?donus=' . urlencode('/' . $mesaj_url)) ?>" class="btn btn-koyu btn-tam btn-ikonlu">
                    <i class="ph-light ph-chat-circle-text" aria-hidden="true"></i>
                    <?= $ben && sohbet_getir(sohbet_id($ilan['id'], $ben['id'])) ? 'Sohbete devam et' : 'Satıcıya mesaj gönder' ?>
                </a>
            <?php elseif ($benim): ?>
                <?php $ilan_sohbet = count(array_filter(kullanici_sohbetleri($ben['id']), fn($s) => $s['ilan_id'] === $ilan['id'])); ?>
                <a href="mesajlar.php" class="btn btn-koyu btn-tam btn-ikonlu">
                    <i class="ph-light ph-chat-circle-text" aria-hidden="true"></i>
                    <?= $ilan_sohbet ? 'Bu ilan için ' . $ilan_sohbet . ' sohbet' : 'Mesajlarım' ?>
                </a>
            <?php endif; ?>
            <?php if ($sahip): ?>
                <a href="satici.php?id=<?= e($sahip['id']) ?>" class="btn btn-cizgi btn-tam">
                    <?= $benim ? 'Profilimi Gör' : 'Satıcı Profili ve Değerlendir' ?>
                </a>
            <?php endif; ?>
            <?php if ($benim): ?>
                <?php if ($yayinda || ($ilan['durum'] ?? '') === 'onay_bekliyor'): ?>
                    <a href="ilan-duzenle.php?id=<?= e($ilan['id']) ?>" class="btn btn-cizgi btn-tam btn-ikonlu"><i class="ph-light ph-pencil-simple" aria-hidden="true"></i>İlanı Düzenle</a>
                <?php endif; ?>
                <?php if ($yayinda || $satildi): ?>
                    <form method="post" action="ilan-satis.php"<?= $yayinda ? ' data-onay="İlan satıldı olarak işaretlenecek ve listelerden kalkacak. Emin misiniz?"' : '' ?>>
                        <?= csrf_alan() ?>
                        <input type="hidden" name="id" value="<?= e($ilan['id']) ?>">
                        <input type="hidden" name="donus" value="ilan">
                        <input type="hidden" name="islem" value="<?= $yayinda ? 'satildi' : 'yayina_al' ?>">
                        <button type="submit" class="btn btn-cizgi btn-tam btn-ikonlu">
                            <i class="ph-light <?= $yayinda ? 'ph-seal-check' : 'ph-arrow-counter-clockwise' ?>" aria-hidden="true"></i><?= $yayinda ? 'Satıldı olarak işaretle' : 'Tekrar yayına al' ?>
                        </button>
                    </form>
                <?php endif; ?>
                <a href="hesabim.php" class="btn btn-cizgi btn-tam">İlanlarımı Yönet</a>
            <?php endif; ?>
            <div class="guvenlik-notu">
                <strong>Güvenli alışveriş</strong>
                Ürünü görmeden ödeme yapmayın; buluşmayı kampüste, kalabalık bir yerde ayarlayın.
            </div>

            <?php if (!$benim): ?>
                <?php if ($sikayet_etti): ?>
                    <p class="sikayet-bilgi">✓ Bu ilanı şikayet ettiniz; yönetici inceleyecek.</p>
                <?php elseif (!$ben): ?>
                    <a href="giris.php?donus=<?= e(urlencode('/ilan.php?id=' . $ilan['id'])) ?>" class="sikayet-ac">⚑ İlanı şikayet et</a>
                <?php else: ?>
                    <details class="sikayet" <?= $sikayet_hatasi ? 'open' : '' ?>>
                        <summary class="sikayet-ac">⚑ İlanı şikayet et</summary>
                        <form method="post" class="form sikayet-form">
                            <?= csrf_alan() ?>
                            <input type="hidden" name="islem" value="sikayet">
                            <?php if ($sikayet_hatasi): ?><div class="bildirim bildirim-hata"><?= e($sikayet_hatasi) ?></div><?php endif; ?>
                            <label class="alan">Neden
                                <select name="neden" required>
                                    <option value="">Seçin…</option>
                                    <?php foreach (SIKAYET_NEDENLERI as $anahtar => $isim): ?>
                                        <option value="<?= e($anahtar) ?>" <?= ($_POST['neden'] ?? '') === $anahtar ? 'selected' : '' ?>><?= e($isim) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label class="alan">Açıklama <small>(isteğe bağlı)</small>
                                <textarea name="aciklama" rows="3" maxlength="1000" placeholder="Yöneticiye iletmek istediğiniz ayrıntı"><?= e((string)($_POST['aciklama'] ?? '')) ?></textarea>
                            </label>
                            <button type="submit" class="btn btn-koyu btn-tam">Şikayeti Gönder</button>
                        </form>
                    </details>
                <?php endif; ?>
            <?php endif; ?>
        </aside>
    </div>

    <section class="aciklama-bolum">
        <div class="sekme-baslik"><span class="aktif">İlan Açıklaması</span></div>
        <div class="aciklama-metin"><?= nl2br(e($ilan['aciklama'])) ?></div>
    </section>

    <?php require __DIR__ . '/includes/ai-bolum.php'; ?>
</article>
<!-- Mobil: altta sabit fiyat ve ana eylem -->
<div class="mobil-aksiyon">
    <div class="mobil-aksiyon-fiyat">
        <strong><?= e(fiyat_goster($ilan)) ?></strong>
        <span><?= e($sahip['ad'] ?? '') ?><?php if ($satici_puan['sayi']): ?> · ★ <?= e(number_format($satici_puan['ortalama'], 1, ',', '')) ?><?php endif; ?></span>
    </div>
    <?php if ($benim): ?>
        <?php if (in_array($ilan['durum'] ?? 'aktif', ['aktif', 'onay_bekliyor'], true)): ?>
            <a href="ilan-duzenle.php?id=<?= e($ilan['id']) ?>" class="btn btn-koyu btn-ikonlu"><i class="ph-light ph-pencil-simple" aria-hidden="true"></i>Düzenle</a>
        <?php else: ?>
            <a href="hesabim.php" class="btn btn-koyu btn-ikonlu">İlanlarım</a>
        <?php endif; ?>
    <?php elseif ($sahip && $yayinda): ?>
        <?php $mesaj_url = 'mesajlar.php?ilan=' . $ilan['id']; ?>
        <a href="<?= e($ben ? $mesaj_url : 'giris.php?donus=' . urlencode('/' . $mesaj_url)) ?>" class="btn btn-koyu btn-ikonlu"><i class="ph-light ph-chat-circle-text" aria-hidden="true"></i>Mesaj gönder</a>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
