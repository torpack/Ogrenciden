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

/** Satırı data/ai.log'a ekler; elle çalıştırıldıysa ekrana da yazar */
function ai_log(string $satir): void
{
    global $argv;
    $satir = date('c') . ' ' . $satir . "\n";
    file_put_contents(DATA_DIR . '/ai.log', $satir, FILE_APPEND | LOCK_EX);
    if (!in_array('--arkaplan', $argv, true)) echo $satir;
}
if (!gecerli_id($id) || !ilan_getir($id)) {
    fwrite(STDERR, "Kullanım: php tools/ai-degerlendir.php <ilan_id>\n");
    exit(1);
}

// Aynı ilan için aynı anda iki değerlendirme çalışmasın
$kilit = fopen(sys_get_temp_dir() . "/ogrenciden-ai-$id.lock", 'c');
if (!$kilit || !flock($kilit, LOCK_EX | LOCK_NB)) {
    ai_log("$id zaten değerlendiriliyor; çalışan süreç güncel içeriği tekrar değerlendirecek.");
    exit(0);
}

ai_log("$id değerlendirme başladı.");
// İlan değerlendirme sürerken düzenlenirse (o sırada başlatılan süreç kilit yüzünden atlanır)
// sonuç eski içeriğe ait kalmasın: içerik değiştiyse güncel hali için yeniden değerlendir
$tur = 0;
do {
    $baslangic = ai_icerik_izi(ilan_getir($id));
    ai_degerlendir($id);
    $ilan = ilan_getir($id);
} while ($ilan && ai_icerik_izi($ilan) !== $baslangic && ++$tur < 3);
$ai = ilan_getir($id)['ai'] ?? [];
ai_log("$id bitti: " . ($ai['durum'] ?? '?') . (isset($ai['hata']) ? ' — ' . $ai['hata'] : ''));
