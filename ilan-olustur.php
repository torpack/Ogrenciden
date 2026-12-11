<?php
require __DIR__ . '/includes/init.php';

$kullanici = giris_gerekli();

$hatalar = [];
$v = ['baslik' => '', 'aciklama' => '', 'fiyat' => '', 'kategori' => ''];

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

    if (mb_strlen($v['baslik']) < 3 || mb_strlen($v['baslik']) > 100) $hatalar[] = 'Başlık 3-100 karakter olmalı.';
    if (mb_strlen($v['aciklama']) < 10)                                $hatalar[] = 'Açıklama en az 10 karakter olmalı.';
    if (!is_numeric($fiyat) || (float)$fiyat < 0)                      $hatalar[] = 'Geçerli bir fiyat girin.';
    if (!array_key_exists($v['kategori'], KATEGORILER))                $hatalar[] = 'Bir kategori seçin.';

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
            'kategori'  => $v['kategori'],
            'durum'     => 'aktif',
            'gorseller' => gorselleri_kaydet($id, $gorsel['dosyalar']), // data/ilanlar/<id>/img/
            'olusturma' => date('c'),
        ];
        ilan_kaydet($ilan);
        flash('basari', 'İlanınız yayınlandı.');
        yonlendir('ilan.php?id=' . $ilan['id']);
    }
}

$sayfa_basligi = 'İlan Ver';
require __DIR__ . '/includes/header.php';
?>
<section class="kart form-kart genis">
    <h1>Yeni İlan</h1>
    <?php foreach ($hatalar as $h): ?>
        <div class="bildirim bildirim-hata"><?= e($h) ?></div>
    <?php endforeach; ?>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_alan() ?>
        <label>Başlık
            <input type="text" name="baslik" maxlength="100" value="<?= e($v['baslik']) ?>" required>
        </label>
        <label>Kategori
            <select name="kategori" required>
                <option value="">Seçin…</option>
                <?php foreach (KATEGORILER as $anahtar => $isim): ?>
                    <option value="<?= e($anahtar) ?>" <?= $v['kategori'] === $anahtar ? 'selected' : '' ?>><?= e($isim) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Fiyat (₺)
            <input type="text" name="fiyat" inputmode="decimal" value="<?= e($v['fiyat']) ?>" placeholder="0 = ücretsiz" required>
        </label>
        <label>Açıklama
            <textarea name="aciklama" rows="6" required><?= e($v['aciklama']) ?></textarea>
        </label>
        <label>Görseller <span class="soluk">(en fazla <?= GORSEL_MAX_ADET ?>, her biri en çok 5 MB; JPG, PNG, WEBP, GIF)</span>
            <input type="file" name="gorseller[]" id="gorsel-input" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
        </label>
        <div id="gorsel-onizleme" class="gorsel-onizleme"></div>
        <?php if ($hatalar): ?>
            <p class="soluk">Güvenlik nedeniyle görselleri yeniden seçmeniz gerekir.</p>
        <?php endif; ?>
        <button type="submit" class="btn">İlanı Yayınla</button>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
