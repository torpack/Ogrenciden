<?php
/**
 * Açık sohbette yeni mesajları çeker (mesaj.js birkaç saniyede bir çağırır).
 *   GET mesaj-api.php?s=<sohbet_id>&sayi=<sayfadaki mesaj sayısı>
 *   -> { sayi, mesajlar: [...yeniler], okunmamis: menüdeki toplam }
 * Sadece sohbetin iki tarafı okuyabilir. Okunan mesajlar okundu işaretlenir.
 */
require __DIR__ . '/includes/init.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$ben = mevcut_kullanici();
if (!$ben) {
    http_response_code(401);
    exit(json_encode(['hata' => 'Oturum kapalı.']));
}

$sohbet = sohbet_getir((string)($_GET['s'] ?? ''));
if (!$sohbet || !sohbet_katilimci_mi($sohbet, $ben['id'])) {
    http_response_code(404);
    exit(json_encode(['hata' => 'Sohbet bulunamadı.']));
}
session_write_close(); // oturum kilidini bırak, diğer sekmeler beklemesin

$sayi  = max(0, (int)($_GET['sayi'] ?? 0));
$yeni  = array_slice($sohbet['mesajlar'], $sayi);
if ($yeni) sohbet_okundu($sohbet['id'], $ben['id']);

echo json_encode([
    'sayi'      => count($sohbet['mesajlar']),
    'mesajlar'  => array_map(fn($m) => mesaj_json($m, $ben['id']), $yeni),
    'okunmamis' => okunmamis_mesaj_sayisi($ben['id']),
], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
