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
    if (!$kullanici || !password_verify($sifre, $kullanici['sifre_hash'])) {
        $hata = 'E-posta veya şifre hatalı.';
    } elseif (!empty($kullanici['engelli'])) {
        $hata = 'Hesabınız yönetici tarafından engellenmiş.';
    } else {
        giris_yap($kullanici);
        flash('basari', 'Tekrar hoş geldin, ' . $kullanici['ad'] . '!');
        yonlendir($donus);
    }
}

$sayfa_basligi = 'Giriş Yap';
require __DIR__ . '/includes/header.php';
?>
<div class="auth">
    <?php require __DIR__ . '/includes/auth-panel.php'; ?>
    <section class="auth-form">
        <h1>Giriş Yap</h1>
        <p class="auth-alt">Tekrar hoş geldin. Hesabına giriş yap.</p>
        <?php if ($hata): ?>
            <div class="bildirim bildirim-hata"><?= e($hata) ?></div>
        <?php endif; ?>
        <form method="post" class="form">
            <?= csrf_alan() ?>
            <input type="hidden" name="donus" value="<?= e($donus) ?>">
            <label class="alan">E-posta
                <input type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required autofocus>
            </label>
            <label class="alan">Şifre
                <input type="password" name="sifre" autocomplete="current-password" required>
            </label>
            <button type="submit" class="btn btn-altin btn-tam btn-buyuk">Giriş Yap</button>
        </form>
        <p class="auth-gecis">Hesabın yok mu? <a href="kayit.php">Hemen üye ol</a></p>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
