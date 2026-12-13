<?php
/**
 * Favoriye ekle / çıkar (POST). Kalp butonu fetch ile çağırır ve JSON alır;
 * JavaScript yoksa form normal gönderilir ve sayfaya geri dönülür.
 *   id    = ilan id
 *   donus = ilan | favoriler  (JS'siz gönderimde nereye dönüleceği)
 */
require __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    yonlendir('index.php');
}
csrf_dogrula();

$json  = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
$id    = (string)($_POST['id'] ?? '');
$donus = ($_POST['donus'] ?? '') === 'favoriler' ? 'favoriler.php' : 'ilan.php?id=' . (gecerli_id($id) ? $id : '');
$cevap = function (int $kod, array $veri) use ($json, $donus) {
    if ($json) {
        http_response_code($kod);
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode($veri, JSON_UNESCAPED_UNICODE));
    }
    if (isset($veri['hata'])) flash('hata', $veri['hata']);
    elseif (isset($veri['mesaj'])) flash('basari', $veri['mesaj']);
    yonlendir($donus);
};

$ben = mevcut_kullanici();
if (!$ben) {
    $giris = 'giris.php?donus=' . urlencode('/' . $donus);
    if ($json) $cevap(401, ['hata' => 'Favorilere eklemek için giriş yapın.', 'giris' => $giris]);
    flash('uyari', 'Favorilere eklemek için giriş yapın.');
    yonlendir($giris);
}
if (!gecerli_id($id)) {
    $cevap(400, ['hata' => 'Geçersiz ilan.']);
}

$ilan = ilan_getir($id);
// Favoriden çıkarmak her zaman serbest (ilan silinmiş olsa bile); eklemek sadece açık ilanlara ve başkasının ilanına
if (!favori_mi($ben, $id)) {
    if (!ilan_herkese_acik($ilan)) $cevap(404, ['hata' => 'Bu ilan artık yayında değil.']);
    if ($ilan['sahip_id'] === $ben['id']) $cevap(400, ['hata' => 'Kendi ilanınızı favorilere ekleyemezsiniz.']);
}

$favori = favori_degistir($ben['id'], $id);
$cevap(200, [
    'favori' => $favori,
    'sayi'   => favori_sayisi($id),
    'mesaj'  => $favori ? 'Favorilerinize eklendi.' : 'Favorilerinizden çıkarıldı.',
]);
