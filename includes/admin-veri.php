<?php
/**
 * Yönetim paneli › Veri Tarayıcısı. admin.php içinden include edilir.
 *   k        koleksiyon (kullanicilar, ilanlar, ...)
 *   g        görünüm: tablo | json
 *   q        arama (kaydın tüm alanlarında)
 *   sira/yon sıralama
 *   s        sayfa
 *   duzenle  düzenlenecek kaydın id'si · yeni=1 yeni kayıt
 * @var array  $admin
 * @var ?array $veri_form  kaydetme hatası olduysa: ['hatalar', 'metin', 'eski_id']
 */
$vk  = (string)($_GET['k'] ?? 'ilanlar');
if (!isset(VERI_KOLEKSIYONLARI[$vk])) $vk = 'ilanlar';
$vg  = ($_GET['g'] ?? '') === 'json' ? 'json' : 'tablo';
$vq  = trim((string)($_GET['q'] ?? ''));
$vs  = max(1, (int)($_GET['s'] ?? 1));
$sira = (string)($_GET['sira'] ?? '');
$yon  = ($_GET['yon'] ?? '') === 'azalan' ? 'azalan' : 'artan';
const VERI_SAYFA = 20;

$v_url = function (array $degisen = []) use ($vk, $vg, $vq, $sira, $yon): string {
    $p = array_merge(['b' => 'veri', 'k' => $vk, 'g' => $vg, 'q' => $vq, 'sira' => $sira, 'yon' => $yon], $degisen);
    return 'admin.php?' . http_build_query(array_filter($p, fn($x) => $x !== '' && $x !== null && $x !== 'tablo' && $x !== 'artan'));
};

$editor_id = (string)($_GET['duzenle'] ?? '');
$yeni      = isset($_GET['yeni']);
if ($veri_form ?? null) {
    $editor_id = (string)$veri_form['eski_id'];
    $yeni      = $veri_form['eski_id'] === null;
}

$VERI_YARDIM = [
    'kullanicilar'     => ['Şifre özeti burada gösterilmez ve korunur.', 'Şifreyi değiştirmek için "sifre" alanı ekleyin (en az 6 karakter).', '"rol": "uye" ya da "admin".', 'Silmek kullanıcının ilanlarını, sohbetlerini, şikayet ve değerlendirmelerini de siler.'],
    'ilanlar'          => ['"durum": ' . implode(', ', array_keys(ILAN_DURUMLARI)) . '.', '"kategori" / "alt_kategori" sitedeki anahtarlardan olmalı (ör. elektronik / telefon).', '"gorseller" sadece ilanın klasöründeki dosyaları içerebilir; yeni fotoğraf düzenleme sayfasından yüklenir.', 'Silmek fotoğrafları da siler.'],
    'sohbetler'        => ['Her mesaj: id, gonderen_id, metin, tarih.', '"okunan": hangi kullanıcının kaç mesajı okuduğu.'],
    'sikayetler'       => ['"durum": ' . implode(', ', array_keys(SIKAYET_DURUMLARI)) . '.', '"neden": ' . implode(', ', array_keys(SIKAYET_NEDENLERI)) . '.'],
    'degerlendirmeler' => ['"puan": 1–5 arası tam sayı.', 'Satıcının ortalaması ve güven kuralı bu kayıtlardan hesaplanır.'],
];
?>
<div class="sonuc-ust">
    <div>
        <h1 class="sonuc-baslik">Veri Tarayıcısı</h1>
        <p class="sonuc-ozet">Sitenin bütün verisi: JSON dosyalarını tablo ya da ham JSON olarak gör, kayıt ekle, düzenle, sil.</p>
    </div>
</div>

<nav class="veri-koleksiyonlar" aria-label="Koleksiyonlar">
    <?php foreach (VERI_KOLEKSIYONLARI as $anahtar => $kol): ?>
        <a href="admin.php?b=veri&amp;k=<?= e($anahtar) ?><?= $vg === 'json' ? '&amp;g=json' : '' ?>" class="<?= $anahtar === $vk ? 'aktif' : '' ?>">
            <i class="ph-light ph-<?= e($kol['ikon']) ?>" aria-hidden="true"></i>
            <?= e($kol['ad']) ?> <span><?= count(veri_kayitlar($anahtar)) ?></span>
        </a>
    <?php endforeach; ?>
</nav>

<?php if ($editor_id !== '' || $yeni):
    /* ================= Editör ================= */
    $kayit = $yeni ? null : veri_kayit_getir($vk, $editor_id);
    if (!$yeni && !$kayit): ?>
        <div class="bos-durum"><h2>Kayıt bulunamadı</h2><p>Silinmiş olabilir.</p><a class="btn btn-cizgi" href="<?= e($v_url()) ?>">Listeye dön</a></div>
    <?php else:
        $metin = $veri_form['metin'] ?? json_encode(
            $yeni ? ['id' => ''] + veri_sablon($vk) : veri_editor_hali($vk, $kayit),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        ); ?>
        <div class="veri-editor-duzen">
            <form method="post" class="panel veri-editor" id="veri-editor">
                <?= csrf_alan() ?>
                <input type="hidden" name="islem" value="veri_kaydet">
                <input type="hidden" name="k" value="<?= e($vk) ?>">
                <input type="hidden" name="eski_id" value="<?= e($yeni ? '' : $editor_id) ?>">
                <div class="veri-editor-ust">
                    <h2><?= $yeni ? 'Yeni kayıt' : 'Kaydı düzenle' ?> <span class="soluk">· <?= e(VERI_KOLEKSIYONLARI[$vk]['ad']) ?><?= $yeni ? '' : ' · ' . e($editor_id) ?></span></h2>
                    <span class="veri-json-durum" id="veri-json-durum" aria-live="polite"></span>
                </div>
                <?php foreach ($veri_form['hatalar'] ?? [] as $h): ?>
                    <div class="bildirim bildirim-hata"><?= e($h) ?></div>
                <?php endforeach; ?>
                <textarea name="json" id="veri-json" class="veri-json-alan" spellcheck="false" autocomplete="off" rows="22" aria-label="Kayıt (JSON)"><?= e((string)$metin) ?></textarea>
                <div class="veri-editor-alt">
                    <button type="button" class="btn btn-cizgi" id="veri-bicimlendir">Biçimlendir</button>
                    <span class="soluk kucuk">Ctrl+S kaydeder · Tab girinti ekler (çıkmak için Esc, sonra Tab)</span>
                    <span class="bosluk"></span>
                    <a href="<?= e($v_url()) ?>" class="btn btn-cizgi">Vazgeç</a>
                    <button type="submit" class="btn btn-altin"><?= $yeni ? 'Ekle' : 'Kaydet' ?></button>
                </div>
            </form>
            <aside class="panel veri-yardim">
                <h3 class="panel-baslik">Bu tabloda</h3>
                <ul>
                    <?php if ($yeni): ?><li>"id" boş kalırsa otomatik üretilir.</li><?php else: ?><li>"id" değiştirilemez.</li><?php endif; ?>
                    <?php foreach ($VERI_YARDIM[$vk] as $satir): ?><li><?= e($satir) ?></li><?php endforeach; ?>
                    <li>Kaydetmeden önce alan tipleri kontrol edilir; bozuk kayıt siteye yazılmaz.</li>
                </ul>
                <p class="kucuk soluk">Dosya: <code><?= e(VERI_KOLEKSIYONLARI[$vk]['dosya']) ?></code></p>
                <?php if (!$yeni): ?>
                    <?= islem_butonu('veri_sil', $editor_id, 'Bu kaydı sil', 'btn-mini-kirmizi', ['k' => $vk], 'Bu kayıt kalıcı olarak silinecek' . (in_array($vk, ['kullanicilar', 'ilanlar'], true) ? ' (bağlı veriler de silinir)' : '') . '. Emin misiniz?') ?>
                <?php endif; ?>
            </aside>
        </div>
    <?php endif; ?>

<?php else:
    /* ================= Liste: tablo / JSON ================= */
    $tum = veri_kayitlar($vk);
    if ($vq !== '') {
        $iq = mb_strtolower($vq);
        $tum = array_values(array_filter($tum, fn($r) => str_contains(mb_strtolower((string)json_encode(veri_goster($vk, $r), JSON_UNESCAPED_UNICODE)), $iq)));
    }
    // Sütunlar: kayıtlarda geçen bütün alanlar, ilk görüldükleri sırayla; id en başta
    $sutunlar = ['id' => true];
    foreach ($tum as $r) foreach (array_keys($r) as $a) $sutunlar[$a] = true;
    $sutunlar = array_keys($sutunlar);
    if ($sira !== '' && in_array($sira, $sutunlar, true)) {
        $anahtar = fn($x) => is_array($x) ? count($x) : (is_bool($x) ? (int)$x : $x);
        usort($tum, function ($a, $b) use ($sira, $yon, $anahtar) {
            $x = $anahtar($a[$sira] ?? null); $y = $anahtar($b[$sira] ?? null);
            $c = (is_numeric($x) && is_numeric($y)) ? $x <=> $y : strnatcasecmp((string)$x, (string)$y);
            return $yon === 'azalan' ? -$c : $c;
        });
    }
    $toplam  = count($tum);
    $sayfa_s = max(1, (int)ceil($toplam / VERI_SAYFA));
    $vs      = min($vs, $sayfa_s);
    $sayfa   = array_slice($tum, ($vs - 1) * VERI_SAYFA, VERI_SAYFA);
    $bagli_not = in_array($vk, ['kullanicilar', 'ilanlar'], true) ? ' (bağlı veriler de silinir)' : '';
    ?>
    <div class="veri-arac">
        <form method="get" class="veri-ara" role="search">
            <input type="hidden" name="b" value="veri"><input type="hidden" name="k" value="<?= e($vk) ?>">
            <?php if ($vg === 'json'): ?><input type="hidden" name="g" value="json"><?php endif; ?>
            <i class="ph-light ph-magnifying-glass" aria-hidden="true"></i>
            <input type="search" name="q" value="<?= e($vq) ?>" placeholder="Bütün alanlarda ara…" aria-label="Kayıtlarda ara">
        </form>
        <div class="veri-gorunum" role="group" aria-label="Görünüm">
            <a href="<?= e($v_url(['g' => 'tablo', 's' => null])) ?>" class="<?= $vg === 'tablo' ? 'secili' : '' ?>"><i class="ph-light ph-table" aria-hidden="true"></i>Tablo</a>
            <a href="<?= e($v_url(['g' => 'json', 's' => null])) ?>" class="<?= $vg === 'json' ? 'secili' : '' ?>"><i class="ph-light ph-brackets-curly" aria-hidden="true"></i>JSON</a>
        </div>
        <a href="<?= e($v_url(['indir' => 1])) ?>" class="btn btn-cizgi btn-ikonlu"><i class="ph-light ph-download-simple" aria-hidden="true"></i>İndir</a>
        <a href="<?= e($v_url(['yeni' => 1])) ?>" class="btn btn-koyu btn-ikonlu"><i class="ph-light ph-plus" aria-hidden="true"></i>Yeni kayıt</a>
    </div>
    <p class="veri-ozet soluk kucuk">
        <strong><?= $toplam ?></strong> kayıt<?= $vq !== '' ? ' (“' . e($vq) . '” için)' : '' ?> · <code><?= e(VERI_KOLEKSIYONLARI[$vk]['dosya']) ?></code>
    </p>

    <?php if (!$sayfa): ?>
        <div class="bos-durum"><div class="bos-ikon">◇</div><h2><?= $vq !== '' ? 'Eşleşen kayıt yok' : 'Bu tablo boş' ?></h2>
            <a href="<?= e($v_url(['yeni' => 1])) ?>" class="btn btn-koyu">Yeni kayıt ekle</a></div>

    <?php elseif ($vg === 'json'): ?>
        <pre class="veri-json"><code><?= veri_json_html(array_map(fn($r) => veri_goster($vk, $r), $sayfa)) ?></code></pre>

    <?php else: ?>
        <div class="tablo-kap veri-tablo-kutu">
            <table class="tablo veri-tablo">
                <thead>
                    <tr>
                        <th class="veri-islem-sutun"><span class="gizli">İşlemler</span></th>
                        <?php foreach ($sutunlar as $s):
                            $aktif = $sira === $s;
                            $yeni_yon = $aktif && $yon === 'artan' ? 'azalan' : 'artan'; ?>
                            <th aria-sort="<?= $aktif ? ($yon === 'artan' ? 'ascending' : 'descending') : 'none' ?>">
                                <a href="<?= e($v_url(['sira' => $s, 'yon' => $yeni_yon, 's' => null])) ?>"><?= e($s) ?><?= $aktif ? ($yon === 'artan' ? ' ↑' : ' ↓') : '' ?></a>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sayfa as $r): $r = veri_goster($vk, $r); $rid = (string)($r['id'] ?? ''); ?>
                        <tr>
                            <td class="veri-islem-sutun">
                                <a href="<?= e($v_url(['duzenle' => $rid])) ?>" class="btn-mini" title="Düzenle" aria-label="<?= e($rid) ?> kaydını düzenle"><i class="ph-light ph-pencil-simple" aria-hidden="true"></i></a>
                                <form method="post" class="satir-form" data-onay="<?= e($rid . ' kaydı kalıcı olarak silinecek' . $bagli_not . '. Emin misiniz?') ?>">
                                    <?= csrf_alan() ?>
                                    <input type="hidden" name="islem" value="veri_sil"><input type="hidden" name="k" value="<?= e($vk) ?>"><input type="hidden" name="id" value="<?= e($rid) ?>">
                                    <button type="submit" class="btn-mini btn-mini-kirmizi" title="Sil" aria-label="<?= e($rid) ?> kaydını sil"><i class="ph-light ph-trash" aria-hidden="true"></i></button>
                                </form>
                            </td>
                            <?php foreach ($sutunlar as $s): ?>
                                <td><?= array_key_exists($s, $r) ? veri_hucre($r[$s]) : '<span class="vh-yok">—</span>' ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($sayfa_s > 1): ?>
        <nav class="sayfalama" aria-label="Sayfalar">
            <?php for ($i = 1; $i <= $sayfa_s; $i++): ?>
                <a href="<?= e($v_url(['s' => $i])) ?>" class="<?= $i === $vs ? 'aktif' : '' ?>"<?= $i === $vs ? ' aria-current="page"' : '' ?>><?= $i ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
