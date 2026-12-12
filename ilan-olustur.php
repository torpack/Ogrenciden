<?php
require __DIR__ . '/includes/init.php';

$kullanici = giris_gerekli();
$onay      = onay_durumu($kullanici); // düşük puan / şikayet -> yönetici onayı gerekir

$hatalar = [];
$v = ['baslik' => '', 'aciklama' => '', 'fiyat' => '', 'kategori' => ''];   // kategori: "ana/alt", örn. elektronik/telefon

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Form, PHP'nin post_max_size sınırını aşarsa $_POST ve $_FILES boş gelir
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('hata', 'Yüklenen dosyaların toplam boyutu çok büyük.');
        yonlendir('ilan-olustur.php');
    }
    csrf_dogrula();
    foreach ($v as $alan => $_) {
        $v[$alan] = trim((string)($_POST[$alan] ?? ''));
    }
    $fiyat = str_replace(',', '.', $v['fiyat']);
    [$ana_kat, $alt_kat] = array_pad(explode('/', $v['kategori'], 2), 2, '');

    if (mb_strlen($v['baslik']) < 3 || mb_strlen($v['baslik']) > 100) $hatalar[] = 'Başlık 3-100 karakter olmalı.';
    if (mb_strlen($v['aciklama']) < 10)                                $hatalar[] = 'Açıklama en az 10 karakter olmalı.';
    if (!is_numeric($fiyat) || (float)$fiyat < 0)                      $hatalar[] = 'Geçerli bir fiyat girin.';
    if (!isset(ALT_KATEGORILER[$ana_kat][$alt_kat]))                   $hatalar[] = 'Bir kategori seçin.';

    $gorsel = gorselleri_dogrula($_FILES['gorseller'] ?? []);
    $hatalar = array_merge($hatalar, $gorsel['hatalar']);

    if (!$hatalar) {
        $id = yeni_id();
        $ilan = [
            'id'        => $id,
            'sahip_id'  => $kullanici['id'],   // ilanı sahibine bağlayan alan
            'baslik'    => $v['baslik'],
            'aciklama'  => $v['aciklama'],
            'fiyat'     => round((float)$fiyat, 2),
            'kategori'     => $ana_kat,
            'alt_kategori' => $alt_kat,
            'durum'     => $onay['gerekli'] ? 'onay_bekliyor' : 'aktif',
            'gorseller' => gorselleri_kaydet($id, $gorsel['dosyalar']), // data/ilanlar/<id>/img/
            'olusturma' => date('c'),
        ];
        ilan_kaydet($ilan);
        if (ai_aktif()) {
            ai_arkaplan_baslat($ilan['id']); // değerlendirme arka planda, sayfa beklemez
        }
        $mesaj = $onay['gerekli'] ? 'İlanınız alındı ve yönetici onayına gönderildi. Onaylanınca yayına girecek.' : 'İlanınız yayınlandı.';
        flash($onay['gerekli'] ? 'uyari' : 'basari', $mesaj . (ai_aktif() ? ' AI değerlendirmesi birkaç saniye içinde eklenecek.' : ''));
        yonlendir('ilan.php?id=' . $ilan['id']);
    }
}

$sayfa_basligi = 'İlan Ver';
require __DIR__ . '/includes/header.php';
?>
<nav class="kirinti" aria-label="Konum">
    <a href="index.php">Ana Sayfa</a><span>›</span><span>İlan Ver</span>
</nav>

<div class="form-sayfa">
    <header class="form-sayfa-ust">
        <h1>Yeni İlan Ver</h1>
        <p>İlanın birkaç saniye içinde yayına girer. Net fotoğraflar ve detaylı açıklama daha hızlı satar.</p>
    </header>

    <?php if ($onay['gerekli']): ?>
        <div class="bildirim bildirim-uyari">
            <strong>İlanlarınız yönetici onayından geçecek.</strong>
            Nedeni: <?= e(implode('; ', $onay['nedenler'])) ?>. İlanınız onaylanana kadar sadece siz ve yöneticiler görebilir.
        </div>
    <?php endif; ?>

    <?php foreach ($hatalar as $h): ?>
        <div class="bildirim bildirim-hata"><?= e($h) ?></div>
    <?php endforeach; ?>

    <form method="post" enctype="multipart/form-data" class="form">
        <?= csrf_alan() ?>

        <section class="form-bolum">
            <div class="form-bolum-baslik"><span class="adim">1</span><h2>Temel Bilgiler</h2></div>
            <label class="alan">İlan Başlığı
                <input type="text" name="baslik" maxlength="100" value="<?= e($v['baslik']) ?>" placeholder="Örn. Calculus 8. baskı, temiz" required>
            </label>
            <div class="alan-cift">
                <label class="alan">Kategori
                    <select name="kategori" required>
                        <option value="">Seçin…</option>
                        <?php foreach (KATEGORILER as $anahtar => $isim): ?>
                            <optgroup label="<?= e($isim) ?>">
                                <?php foreach (ALT_KATEGORILER[$anahtar] as $alt => $alt_isim): $deger = $anahtar . '/' . $alt; ?>
                                    <option value="<?= e($deger) ?>" <?= $v['kategori'] === $deger ? 'selected' : '' ?>><?= e($alt_isim) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="alan">Fiyat
                    <span class="girdi-ek">
                        <input type="text" name="fiyat" inputmode="decimal" value="<?= e($v['fiyat']) ?>" placeholder="0" required>
                        <span>₺</span>
                    </span>
                    <small>Ücretsiz vermek için 0 yazın.</small>
                </label>
            </div>
        </section>

        <section class="form-bolum">
            <div class="form-bolum-baslik"><span class="adim">2</span><h2>Açıklama</h2></div>
            <label class="alan">Ürünü anlatın
                <textarea name="aciklama" rows="7" placeholder="Durumu, kullanım süresi, teslim yeri…" required><?= e($v['aciklama']) ?></textarea>
            </label>
        </section>

        <section class="form-bolum">
            <div class="form-bolum-baslik"><span class="adim">3</span><h2>Fotoğraflar</h2></div>
            <label class="yukleme-alani" for="gorsel-input">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 16V4m0 0-4 4m4-4 4 4"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
                <strong>Fotoğraf seçmek için tıklayın</strong>
                <span>En fazla <?= GORSEL_MAX_ADET ?> fotoğraf · her biri en çok 5 MB · JPG, PNG, WEBP, GIF</span>
                <span>İlk fotoğraf kapak olarak kullanılır.</span>
            </label>
            <input type="file" name="gorseller[]" id="gorsel-input" class="gizli-dosya" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
            <div id="gorsel-onizleme" class="gorsel-onizleme"></div>
            <?php if ($hatalar): ?>
                <p class="ipucu">Güvenlik nedeniyle fotoğrafları yeniden seçmeniz gerekir.</p>
            <?php endif; ?>
        </section>

        <div class="form-alt">
            <a href="index.php" class="btn btn-cizgi">Vazgeç</a>
            <button type="submit" class="btn btn-altin btn-buyuk">İlanı Yayınla</button>
        </div>
    </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
