<?php
/**
 * İlan sahibinin ilanını "satıldı" olarak işaretlemesi ya da tekrar yayına alması (POST).
 *   id    = ilan id
 *   islem = satildi | yayina_al
 *   donus = ilan | hesabim
 */
require __DIR__ . '/includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    yonlendir('hesabim.php');
}
csrf_dogrula();
$ben = giris_gerekli();

$ilan  = ilan_getir((string)($_POST['id'] ?? ''));
$islem = (string)($_POST['islem'] ?? '');
$donus = ($_POST['donus'] ?? '') === 'ilan' && $ilan ? 'ilan.php?id=' . $ilan['id'] : 'hesabim.php';

if (!$ilan || $ilan['sahip_id'] !== $ben['id']) {
    flash('hata', 'Bu ilan üzerinde işlem yetkiniz yok.');
    yonlendir('hesabim.php');
}

$durum = $ilan['durum'] ?? 'aktif';
if ($islem === 'satildi' && $durum === 'aktif') {
    ilan_satis_degistir($ilan, true);
    flash('basari', '“' . $ilan['baslik'] . '” satıldı olarak işaretlendi. Hayırlı olsun! İlan listelerden kalktı; sayfası “Satıldı” olarak görünmeye devam ediyor.');
} elseif ($islem === 'yayina_al' && $durum === 'satildi') {
    // Onaya tabi satıcının ilanı tekrar yayına çıkarken yönetici onayından geçer
    $onay = onay_durumu($ben);
    $ilan = ilan_satis_degistir($ilan, false);
    if ($onay['gerekli']) {
        $ilan['durum'] = 'onay_bekliyor';
        ilan_kaydet($ilan);
        flash('basari', '“' . $ilan['baslik'] . '” yönetici onayına gönderildi; onaylanınca tekrar yayına girecek.');
    } else {
        flash('basari', '“' . $ilan['baslik'] . '” tekrar yayında.');
    }
} else {
    flash('uyari', 'Bu işlem ilanın şu anki durumunda yapılamaz.');
}
yonlendir($donus);
