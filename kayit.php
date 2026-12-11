<?php
require __DIR__ . '/includes/init.php';

if (mevcut_kullanici()) {
    yonlendir('index.php');
}

$hatalar = [];
$ad = $email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    $ad     = trim((string)($_POST['ad'] ?? ''));
    $email  = trim((string)($_POST['email'] ?? ''));
    $sifre  = (string)($_POST['sifre'] ?? '');
    $sifre2 = (string)($_POST['sifre2'] ?? '');

    if (mb_strlen($ad) < 2)                          $hatalar[] = 'Ad soyad en az 2 karakter olmalı.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))  $hatalar[] = 'Geçerli bir e-posta girin.';
    if (strlen($sifre) < 6)                          $hatalar[] = 'Şifre en az 6 karakter olmalı.';
    if ($sifre !== $sifre2)                          $hatalar[] = 'Şifreler eşleşmiyor.';
    if (!$hatalar && kullanici_bul_email($email))    $hatalar[] = 'Bu e-posta ile zaten bir hesap var.';

    if (!$hatalar) {
        $kullanici = kullanici_ekle($ad, $email, $sifre);
        giris_yap($kullanici);
        flash('basari', 'Hesabınız oluşturuldu. Hoş geldiniz!');
        yonlendir('index.php');
    }
}

$sayfa_basligi = 'Kayıt Ol';
require __DIR__ . '/includes/header.php';
?>
<section class="kart form-kart">
    <h1>Kayıt Ol</h1>
    <?php foreach ($hatalar as $h): ?>
        <div class="bildirim bildirim-hata"><?= e($h) ?></div>
    <?php endforeach; ?>
    <form method="post" novalidate>
        <?= csrf_alan() ?>
        <label>Ad Soyad
            <input type="text" name="ad" value="<?= e($ad) ?>" required>
        </label>
        <label>E-posta
            <input type="email" name="email" value="<?= e($email) ?>" required>
        </label>
        <label>Şifre
            <input type="password" name="sifre" minlength="6" required>
        </label>
        <label>Şifre (tekrar)
            <input type="password" name="sifre2" minlength="6" required>
        </label>
        <button type="submit" class="btn">Hesap Oluştur</button>
    </form>
    <p class="soluk">Zaten hesabın var mı? <a href="giris.php">Giriş yap</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
