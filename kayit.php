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
<div class="auth">
    <?php require __DIR__ . '/includes/auth-panel.php'; ?>
    <section class="auth-form">
        <h1>Hesap Aç</h1>
        <p class="auth-alt">Birkaç saniyede üye ol, hemen ilan vermeye başla.</p>
        <?php foreach ($hatalar as $h): ?>
            <div class="bildirim bildirim-hata"><?= e($h) ?></div>
        <?php endforeach; ?>
        <form method="post" class="form" novalidate>
            <?= csrf_alan() ?>
            <label class="alan">Ad Soyad
                <input type="text" name="ad" value="<?= e($ad) ?>" autocomplete="name" required>
            </label>
            <label class="alan">E-posta
                <input type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
            </label>
            <div class="alan-cift">
                <label class="alan">Şifre
                    <input type="password" name="sifre" minlength="6" autocomplete="new-password" required>
                </label>
                <label class="alan">Şifre (tekrar)
                    <input type="password" name="sifre2" minlength="6" autocomplete="new-password" required>
                </label>
            </div>
            <button type="submit" class="btn btn-altin btn-tam btn-buyuk">Hesap Oluştur</button>
        </form>
        <p class="auth-gecis">Zaten üye misin? <a href="giris.php">Giriş yap</a></p>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
