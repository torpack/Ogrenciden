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
    $form    = ilan_formu_oku();
    $v       = $form['v'];
    $hatalar = $form['hatalar'];

    $gorsel = gorselleri_dogrula($_FILES['gorseller'] ?? []);
    $hatalar = array_merge($hatalar, $gorsel['hatalar']);

    if (!$hatalar) {
        $id = yeni_id();
        $ilan = [
            'id'        => $id,
            'sahip_id'  => $kullanici['id'],   // ilanı sahibine bağlayan alan
            'durum'     => $onay['gerekli'] ? 'onay_bekliyor' : 'aktif',
            'gorseller' => gorselleri_kaydet($id, $gorsel['dosyalar']), // data/ilanlar/<id>/img/
            'olusturma' => date('c'),
        ] + $form['veri'];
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

    <?php
    $gonder_metni = 'İlanı Yayınla';
    $vazgec_url   = 'index.php';
    require __DIR__ . '/includes/ilan-form.php';
    ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
