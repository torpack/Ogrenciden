<?php
require __DIR__ . '/includes/init.php';

if (mevcut_kullanici()) {
    yonlendir('index.php');
}

// Sadece site içi dönüş adreslerine izin ver
$donus = (string)($_GET['donus'] ?? $_POST['donus'] ?? 'index.php');
if (!preg_match('#^/?[a-zA-Z0-9_\-./?=&%]*$#', $donus) || str_starts_with($donus, '//')) {
    $donus = 'index.php';
}

$hata = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    $email = trim((string)($_POST['email'] ?? ''));
    $sifre = (string)($_POST['sifre'] ?? '');

    $kullanici = kullanici_bul_email($email);
    if ($kullanici && password_verify($sifre, $kullanici['sifre_hash'])) {
        giris_yap($kullanici);
        flash('basari', 'Tekrar hoş geldin, ' . $kullanici['ad'] . '!');
        yonlendir($donus);
    }
    $hata = 'E-posta veya şifre hatalı.';
}

$sayfa_basligi = 'Giriş Yap';
require __DIR__ . '/includes/header.php';
?>
<section class="kart form-kart">
    <h1>Giriş Yap</h1>
    <?php if ($hata): ?>
        <div class="bildirim bildirim-hata"><?= e($hata) ?></div>
    <?php endif; ?>
    <form method="post">
        <?= csrf_alan() ?>
        <input type="hidden" name="donus" value="<?= e($donus) ?>">
        <label>E-posta
            <input type="email" name="email" value="<?= e($email) ?>" required autofocus>
        </label>
        <label>Şifre
            <input type="password" name="sifre" required>
        </label>
        <button type="submit" class="btn">Giriş Yap</button>
    </form>
    <p class="soluk">Hesabın yok mu? <a href="kayit.php">Kayıt ol</a></p>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
