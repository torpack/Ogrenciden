<?php
/**
 * Bir ilanın AI değerlendirmesini çalıştırır. Site bunu ilan oluşturulunca arka planda başlatır;
 * elle de çalıştırılabilir:
 *
 *   php tools/ai-degerlendir.php <ilan_id>
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require dirname(__DIR__) . '/includes/init.php';

$id = (string)($argv[1] ?? '');
if (!gecerli_id($id) || !ilan_getir($id)) {
    fwrite(STDERR, "Kullanım: php tools/ai-degerlendir.php <ilan_id>\n");
    exit(1);
}

// Aynı ilan için aynı anda iki değerlendirme çalışmasın
$kilit = fopen(sys_get_temp_dir() . "/ogrenciden-ai-$id.lock", 'c');
if (!$kilit || !flock($kilit, LOCK_EX | LOCK_NB)) {
    echo date('c') . " $id zaten değerlendiriliyor, atlandı.\n";
    exit(0);
}

echo date('c') . " $id değerlendirme başladı.\n";
ai_degerlendir($id);
$ai = ilan_getir($id)['ai'] ?? [];
echo date('c') . " $id bitti: " . ($ai['durum'] ?? '?') . (isset($ai['hata']) ? ' — ' . $ai['hata'] : '') . "\n";
