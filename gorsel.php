<?php
// data/ klasörü dışarıya kapalı; ilan görselleri bu betik üzerinden sunulur.
// Kullanım: gorsel.php?ilan=<ilan_id>&ad=<dosya_adi>
require __DIR__ . '/includes/init.php';

$ilan_id = (string)($_GET['ilan'] ?? '');
$ad      = (string)($_GET['ad'] ?? '');

// Sadece beklenen biçimdeki adlara izin ver (klasör dışına çıkmayı engeller)
if (!gecerli_id($ilan_id) || !gecerli_gorsel_adi($ad)) {
    http_response_code(404);
    exit;
}

$yol = ilan_img_klasoru($ilan_id) . '/' . $ad;
if (!is_file($yol)) {
    http_response_code(404);
    exit;
}

$tipler = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];
$uzanti = pathinfo($ad, PATHINFO_EXTENSION);

header_remove('Pragma');   // session_start'ın eklediği "önbellekleme" başlıklarını kaldır
header_remove('Expires');
header('Content-Type: ' . $tipler[$uzanti]);
header('Content-Length: ' . filesize($yol));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=604800'); // dosya adları benzersiz, uzun önbellek güvenli
readfile($yol);
