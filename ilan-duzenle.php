<?php
require __DIR__ . '/includes/init.php';

$kullanici = giris_gerekli();
$ilan      = ilan_getir((string)($_GET['id'] ?? ''));

// Sadece ilanın sahibi düzenleyebilir
if (!$ilan || $ilan['sahip_id'] !== $kullanici['id']) {
    flash('hata', 'Bu ilanı düzenleme yetkiniz yok.');
    yonlendir('hesabim.php');
}
// Yönetici kaldırdıysa düzenleyip yeniden yayına sokmak mümkün olmasın
if (($ilan['durum'] ?? 'aktif') === 'kaldirildi') {
    flash('hata', 'Yayından kaldırılmış ilanlar düzenlenemez.');
    yonlendir('ilan.php?id=' . $ilan['id']);
}
if (($ilan['durum'] ?? 'aktif') === 'satildi') {
    flash('uyari', 'Satılmış ilan düzenlenemez. Düzenlemek için önce “Tekrar yayına al” deyin.');
    yonlendir('ilan.php?id=' . $ilan['id']);
}

$adres   = 'ilan-duzenle.php?id=' . $ilan['id'];
$onay    = onay_durumu($kullanici);
$hatalar = [];
$v = [
    'baslik'   => $ilan['baslik'],
    'aciklama' => $ilan['aciklama'],
    'fiyat'    => str_replace('.', ',', (string)$ilan['fiyat']),
    'kategori' => $ilan['kategori'] . '/' . ($ilan['alt_kategori'] ?? ''),
];
$eski_gorseller = $ilan['gorseller'] ?? [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('hata', 'Yüklenen dosyaların toplam boyutu çok büyük.');
        yonlendir($adres);
    }
    csrf_dogrula();
    $form    = ilan_formu_oku();
    $v       = $form['v'];
    $hatalar = $form['hatalar'];

    // Formdan gelen dosya adlarına güvenme: sadece ilanda gerçekten olanları kabul et
    $silinecek = array_values(array_intersect($eski_gorseller, (array)($_POST['sil'] ?? [])));
    $kalan     = array_values(array_diff($eski_gorseller, $silinecek));
    $kapak     = (string)($_POST['kapak'] ?? '');
    if (in_array($kapak, $kalan, true)) {
        $kalan = array_values(array_unique(array_merge([$kapak], $kalan)));
    }

    $gorsel  = gorselleri_dogrula($_FILES['gorseller'] ?? []);
    $hatalar = array_merge($hatalar, $gorsel['hatalar']);
    $toplam  = count($kalan) + count($gorsel['dosyalar']);
    if ($toplam > GORSEL_MAX_ADET && count($gorsel['dosyalar']) <= GORSEL_MAX_ADET) {
        $hatalar[] = 'Toplam en fazla ' . GORSEL_MAX_ADET . ' fotoğraf olabilir. İlanda ' . count($kalan)
            . ' fotoğraf kalıyor, en fazla ' . max(0, GORSEL_MAX_ADET - count($kalan)) . ' yeni fotoğraf ekleyebilirsiniz.';
    }

    if (!$hatalar) {
        $alanlar = ['baslik', 'aciklama', 'fiyat', 'kategori', 'alt_kategori'];
        $icerik_degisti = (bool)$gorsel['dosyalar'] || $silinecek;
        foreach ($alanlar as $alan) {
            if ((string)($ilan[$alan] ?? '') !== (string)$form['veri'][$alan]) $icerik_degisti = true;
        }
        $sira_degisti = $kalan !== $eski_gorseller;

        if (!$icerik_degisti && !$sira_degisti) {
            flash('uyari', 'Herhangi bir değişiklik yapmadınız.');
            yonlendir('ilan.php?id=' . $ilan['id']);
        }

        $yeni = gorselleri_kaydet($ilan['id'], $gorsel['dosyalar']);
        $guncel = array_merge($ilan, $form['veri'], [
            'gorseller'  => array_merge($kalan, $yeni),
            'guncelleme' => date('c'),
        ]);

        // Onaya tabi satıcı, yayındaki ilanını düzenleyerek denetimi atlayamasın
        $onaya_dustu = $icerik_degisti && $onay['gerekli'] && $guncel['durum'] === 'aktif';
        if ($onaya_dustu) {
            $guncel['durum'] = 'onay_bekliyor';
        }
        // İçerik değiştiyse eski AI değerlendirmesi artık bu ilanı anlatmıyor
        $ai_yeniden = $icerik_degisti && ai_aktif();
        if ($icerik_degisti && !ai_aktif()) {
            unset($guncel['ai']);
        }

        ilan_kaydet($guncel);
        foreach ($silinecek as $ad) {
            @unlink(ilan_img_klasoru($ilan['id']) . '/' . $ad);
        }
        if ($ai_yeniden) {
            ai_arkaplan_baslat($ilan['id']); // yeni sonuç şüpheliyse yöneticiye yine uyarı düşer
        }

        $mesaj = $onaya_dustu
            ? 'Değişiklikler kaydedildi. İlanınız yönetici onayına gönderildi; onaylanınca yeniden yayına girecek.'
            : 'Değişiklikler kaydedildi.';
        flash($onaya_dustu ? 'uyari' : 'basari', $mesaj . ($ai_yeniden ? ' AI değerlendirmesi yenileniyor.' : ''));
        yonlendir('ilan.php?id=' . $ilan['id']);
    }
}

$sayfa_basligi    = 'İlanı Düzenle';
$sekmeleri_gizle  = true;
$geri_url         = 'ilan.php?id=' . $ilan['id'];
require __DIR__ . '/includes/header.php';
?>
<nav class="kirinti" aria-label="Konum">
    <a href="hesabim.php">Hesabım</a><span>›</span>
    <a href="ilan.php?id=<?= e($ilan['id']) ?>"><?= e($ilan['baslik']) ?></a><span>›</span>
    <span>Düzenle</span>
</nav>

<div class="form-sayfa">
    <header class="form-sayfa-ust">
        <h1>İlanı Düzenle</h1>
        <p>Fiyatı, açıklamayı ya da fotoğrafları güncelleyebilirsin. İlan tarihi değişmez.</p>
    </header>

    <?php if ($onay['gerekli'] && ($ilan['durum'] ?? 'aktif') === 'aktif'): ?>
        <div class="bildirim bildirim-uyari">
            <strong>Değişiklikler yönetici onayından geçecek.</strong>
            Nedeni: <?= e(implode('; ', $onay['nedenler'])) ?>. Kaydettiğinizde ilan onaylanana kadar yayından çıkar.
        </div>
    <?php endif; ?>
    <?php if (ai_aktif()): ?>
        <p class="ipucu duzenle-ai-not"><i class="ph-light ph-sparkle" aria-hidden="true"></i> İçerikte değişiklik yaparsan AI değerlendirmesi yeniden yapılır.</p>
    <?php endif; ?>

    <?php foreach ($hatalar as $h): ?>
        <div class="bildirim bildirim-hata"><?= e($h) ?></div>
    <?php endforeach; ?>

    <?php
    $ilan_id          = $ilan['id'];
    $mevcut_gorseller = $eski_gorseller;
    $gonder_metni     = 'Değişiklikleri Kaydet';
    $vazgec_url       = 'ilan.php?id=' . $ilan['id'];
    require __DIR__ . '/includes/ilan-form.php';
    ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
