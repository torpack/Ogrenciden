<?php
/**
 * Yönetici hesabı oluşturur ya da var olan bir hesabı yönetici yapar.
 * Sadece komut satırından çalışır.
 *
 *   php tools/admin-olustur.php <email> "<Ad Soyad>" [şifre]
 *
 * Şifre verilmezse rastgele güçlü bir şifre üretilir ve ekrana yazılır.
 * E-posta zaten kayıtlıysa hesabın şifresine dokunulmaz, sadece rolü 'admin' yapılır.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/includes/init.php';

[$_, $email, $ad, $sifre] = array_pad($argv, 4, null);

if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Kullanım: php tools/admin-olustur.php <email> \"<Ad Soyad>\" [şifre]\n");
    exit(1);
}

$var = kullanici_bul_email($email);
if ($var) {
    kullanici_guncelle($var['id'], ['rol' => 'admin', 'engelli' => false]);
    echo "Var olan hesap yönetici yapıldı: {$var['email']}\n";
    exit(0);
}

$uretildi = $sifre === null;
if ($uretildi) {
    $sifre = rtrim(strtr(base64_encode(random_bytes(12)), '+/', 'Kp'), '=');
} elseif (strlen($sifre) < 8) {
    fwrite(STDERR, "Yönetici şifresi en az 8 karakter olmalı.\n");
    exit(1);
}

$k = kullanici_ekle($ad ?: 'Yönetici', $email, $sifre, 'admin');
echo "Yönetici hesabı oluşturuldu.\n";
echo "E-posta: {$k['email']}\n";
if ($uretildi) {
    echo "Şifre:   $sifre\n";
}
