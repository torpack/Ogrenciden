<?php
/**
 * Mesajlar: solda sohbet listesi, sağda seçili sohbet.
 *   mesajlar.php                 -> sohbet listesi
 *   mesajlar.php?s=<sohbet_id>   -> sohbeti aç
 *   mesajlar.php?ilan=<ilan_id>  -> bu ilanın satıcısına yaz (sohbet varsa ona gider)
 * Mesaj gönderme POST ile; JavaScript varsa fetch ile (JSON yanıt), yoksa normal form.
 */
require __DIR__ . '/includes/init.php';

$ben = giris_gerekli();
$json_istek = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

function json_yanit(array $veri, int $kod = 200): never
{
    http_response_code($kod);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($veri, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

/* ---------- Hangi sohbet? ---------- */
$sohbet = null;
$ilan   = null;
$hata   = '';

$sid     = (string)($_GET['s'] ?? $_POST['s'] ?? '');
$ilan_id = (string)($_GET['ilan'] ?? $_POST['ilan'] ?? '');

if ($sid !== '') {
    $sohbet = sohbet_getir($sid);
    if (!$sohbet || !sohbet_katilimci_mi($sohbet, $ben['id'])) {
        if ($json_istek) json_yanit(['hata' => 'Sohbet bulunamadı.'], 404);
        flash('hata', 'Sohbet bulunamadı.');
        yonlendir('mesajlar.php');
    }
    $ilan = ilan_getir($sohbet['ilan_id']);
} elseif ($ilan_id !== '') {
    $ilan = ilan_getir($ilan_id);
    if (!$ilan || ($ilan['durum'] ?? 'aktif') !== 'aktif') {
        flash('hata', 'Bu ilan yayında değil.');
        yonlendir('mesajlar.php');
    }
    if ($ilan['sahip_id'] === $ben['id']) {
        flash('uyari', 'Kendi ilanınıza mesaj gönderemezsiniz. Alıcıların mesajları burada listelenir.');
        yonlendir('mesajlar.php');
    }
    // Daha önce yazıştıysa o sohbete git
    $mevcut = sohbet_getir(sohbet_id($ilan['id'], $ben['id']));
    if ($mevcut && $_SERVER['REQUEST_METHOD'] !== 'POST') {
        yonlendir('mesajlar.php?s=' . $mevcut['id'] . '#son');
    }
    $sohbet = $mevcut;
}

$karsi_id = $sohbet ? sohbet_karsi_taraf($sohbet, $ben['id']) : ($ilan['sahip_id'] ?? null);
$karsi    = $karsi_id ? kullanici_bul_id($karsi_id) : null;

/* ---------- Mesaj gönder ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_dogrula();
    $metin = trim(str_replace("\r\n", "\n", (string)($_POST['metin'] ?? '')));

    if (!$sohbet && !$ilan) {
        $hata = 'Mesaj gönderilecek sohbet bulunamadı.';
    } elseif (!$karsi || !empty($karsi['engelli'])) {
        $hata = 'Bu kullanıcıya şu an mesaj gönderilemiyor.';
    } else {
        $hata = mesaj_hatasi($metin) ?? '';
    }

    if ($hata === '') {
        // İlan sonradan kaldırıldıysa sohbetteki bilgilerle devam edilir
        $ilan_bilgi = $ilan ?? ['id' => $sohbet['ilan_id'], 'baslik' => $sohbet['ilan_baslik'], 'sahip_id' => $sohbet['satici_id']];
        $alici_id   = $sohbet['alici_id'] ?? $ben['id'];
        $sohbet     = mesaj_ekle($ilan_bilgi, $alici_id, $ben['id'], $metin);
        if (!$sohbet) $hata = 'Mesaj kaydedilemedi, tekrar deneyin.';
    }

    if ($json_istek) {
        if ($hata !== '') json_yanit(['hata' => $hata], 422);
        $son = end($sohbet['mesajlar']);
        json_yanit(['sohbet' => $sohbet['id'], 'sayi' => count($sohbet['mesajlar']), 'mesaj' => mesaj_json($son, $ben['id'])]);
    }
    if ($hata === '') yonlendir('mesajlar.php?s=' . $sohbet['id'] . '#son');
}

/* ---------- Görüntüleme ---------- */
if ($sohbet) sohbet_okundu($sohbet['id'], $ben['id']);
$sohbetler = kullanici_sohbetleri($ben['id']);
$acik      = $sohbet || $ilan;     // sağ panelde bir sohbet var mı (mobilde listeyi gizlemek için)

$kullanici_onbellek = [];
$kisi = function (string $id) use (&$kullanici_onbellek): ?array {
    return $kullanici_onbellek[$id] ??= kullanici_bul_id($id);
};

$on_metin = (string)($_POST['metin'] ?? ($sohbet ? '' : 'Merhaba, ilan hâlâ satışta mı?'));

$sayfa_basligi = 'Mesajlar';
$ek_scriptler  = ['assets/js/mesaj.js'];
$govde_sinif   = 'uygulama-sayfa';
$sekmeleri_gizle = $acik;   // mobilde açık sohbette alt sekmeler gizlenir (yazma çubuğu en altta)
require __DIR__ . '/includes/header.php';
?>
<div class="mesaj-duzen<?= $acik ? ' sohbet-acik' : '' ?>">
    <!-- Sohbet listesi -->
    <aside class="sohbet-listesi" aria-label="Sohbetler">
        <header class="sohbet-listesi-ust">
            <h1>Mesajlar</h1>
        </header>
        <?php if (!$sohbetler && !$ilan): ?>
            <div class="sohbet-bos">
                <i class="ph-light ph-chat-circle-dots" aria-hidden="true"></i>
                <p>Henüz mesajın yok.</p>
                <span>Bir ilanın sayfasındaki "Satıcıya mesaj gönder" ile yazışma başlatabilirsin.</span>
            </div>
        <?php endif; ?>
        <ul>
            <?php if ($ilan && !$sohbet): ?>
                <li>
                    <a class="sohbet-oge aktif" href="mesajlar.php?ilan=<?= e($ilan['id']) ?>">
                        <span class="avatar"><?= e(bas_harfler($karsi['ad'] ?? '?')) ?></span>
                        <span class="sohbet-oge-govde">
                            <span class="sohbet-oge-ust"><strong><?= e($karsi['ad'] ?? 'Satıcı') ?></strong><time>Yeni</time></span>
                            <span class="sohbet-oge-ilan"><?= e($ilan['baslik']) ?></span>
                            <span class="sohbet-oge-son">Yeni sohbet</span>
                        </span>
                    </a>
                </li>
            <?php endif; ?>
            <?php foreach ($sohbetler as $s):
                $o   = $kisi(sohbet_karsi_taraf($s, $ben['id']));
                $son = end($s['mesajlar']);
                $yeni = sohbet_okunmamis($s, $ben['id']);
                $rol  = $s['satici_id'] === $ben['id'] ? 'Alıcı' : 'Satıcı';
            ?>
                <li>
                    <a class="sohbet-oge<?= $sohbet && $sohbet['id'] === $s['id'] ? ' aktif' : '' ?><?= $yeni ? ' okunmamis' : '' ?>" href="mesajlar.php?s=<?= e($s['id']) ?>#son">
                        <span class="avatar"><?= e(bas_harfler($o['ad'] ?? '?')) ?></span>
                        <span class="sohbet-oge-govde">
                            <span class="sohbet-oge-ust">
                                <strong><?= e($o['ad'] ?? 'Silinmiş kullanıcı') ?></strong>
                                <time datetime="<?= e($son['tarih']) ?>"><?= e(sohbet_zaman($son['tarih'])) ?></time>
                            </span>
                            <span class="sohbet-oge-ilan"><?= e($rol) ?> · <?= e($s['ilan_baslik']) ?></span>
                            <span class="sohbet-oge-son">
                                <span class="sohbet-oge-metin"><?= $son['gonderen_id'] === $ben['id'] ? 'Sen: ' : '' ?><?= e(mb_strimwidth($son['metin'], 0, 70, '…')) ?></span>
                                <?php if ($yeni): ?><span class="sohbet-rozet" aria-label="<?= $yeni ?> okunmamış"><?= $yeni ?></span><?php endif; ?>
                            </span>
                        </span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </aside>

    <!-- Seçili sohbet -->
    <section class="sohbet" aria-label="Sohbet">
        <?php if (!$acik): ?>
            <div class="sohbet-sec">
                <i class="ph-light ph-chats-circle" aria-hidden="true"></i>
                <p>Bir sohbet seç</p>
            </div>
        <?php else:
            $ilan_kapak = $ilan && !empty($ilan['gorseller']) ? gorsel_url($ilan['id'], $ilan['gorseller'][0]) : null;
            $mesajlar   = $sohbet['mesajlar'] ?? [];
        ?>
            <header class="sohbet-ust">
                <a href="mesajlar.php" class="sohbet-geri" aria-label="Sohbetlere dön"><i class="ph-light ph-caret-left" aria-hidden="true"></i></a>
                <span class="avatar"><?= e(bas_harfler($karsi['ad'] ?? '?')) ?></span>
                <div class="sohbet-ust-kisi">
                    <strong><?= e($karsi['ad'] ?? 'Silinmiş kullanıcı') ?></strong>
                    <?php if ($karsi): ?><a href="satici.php?id=<?= e($karsi['id']) ?>">Profili gör</a><?php endif; ?>
                </div>
                <?php if ($ilan): ?>
                    <a class="sohbet-ilan" href="ilan.php?id=<?= e($ilan['id']) ?>">
                        <span class="sohbet-ilan-kapak"<?php if ($ilan_kapak): ?> style="background-image:url('<?= e($ilan_kapak) ?>')"<?php endif; ?>><?php if (!$ilan_kapak): ?><?= kategori_ikon($ilan['kategori'], $ilan['alt_kategori'] ?? '') ?><?php endif; ?></span>
                        <span class="sohbet-ilan-bilgi">
                            <span><?= e($ilan['baslik']) ?></span>
                            <strong><?= e(fiyat_goster($ilan)) ?></strong>
                        </span>
                    </a>
                <?php else: ?>
                    <span class="sohbet-ilan sohbet-ilan-yok"><span class="sohbet-ilan-bilgi"><span><?= e($sohbet['ilan_baslik']) ?></span><strong>İlan kaldırıldı</strong></span></span>
                <?php endif; ?>
            </header>

            <div class="sohbet-akis" id="sohbet-akis" data-sohbet="<?= e($sohbet['id'] ?? '') ?>" data-sayi="<?= count($mesajlar) ?>">
                <?php if (!$mesajlar): ?>
                    <div class="sohbet-baslangic" id="sohbet-baslangic">
                        <i class="ph-light ph-hand-waving" aria-hidden="true"></i>
                        <p><strong><?= e($karsi['ad'] ?? 'Satıcı') ?></strong> ile <strong><?= e($ilan['baslik'] ?? '') ?></strong> hakkında yazışma başlat.</p>
                        <span>Buluşmayı kampüste, kalabalık bir yerde ayarlayın; ürünü görmeden ödeme yapmayın.</span>
                    </div>
                <?php endif; ?>
                <?php $onceki_gun = null; foreach ($mesajlar as $m):
                    $gun = date('Y-m-d', strtotime($m['tarih']));
                    if ($gun !== $onceki_gun): $onceki_gun = $gun; ?>
                        <div class="sohbet-gun"><span><?= e($gun === date('Y-m-d') ? 'Bugün' : tarih_bicim($m['tarih'])) ?></span></div>
                    <?php endif; ?>
                    <div class="balon<?= $m['gonderen_id'] === $ben['id'] ? ' benim' : '' ?>">
                        <p><?= nl2br(e($m['metin'])) ?></p>
                        <time datetime="<?= e($m['tarih']) ?>"><?= e(date('H:i', strtotime($m['tarih']))) ?></time>
                    </div>
                <?php endforeach; ?>
                <span id="son"></span>
            </div>

            <?php if ($hata !== ''): ?><div class="bildirim bildirim-hata sohbet-hata"><?= e($hata) ?></div><?php endif; ?>

            <form method="post" class="sohbet-yaz" id="sohbet-yaz" action="mesajlar.php">
                <?= csrf_alan() ?>
                <?php if ($sohbet): ?>
                    <input type="hidden" name="s" value="<?= e($sohbet['id']) ?>">
                <?php else: ?>
                    <input type="hidden" name="ilan" value="<?= e($ilan['id']) ?>">
                <?php endif; ?>
                <label for="mesaj-metin" class="gizli">Mesaj</label>
                <textarea id="mesaj-metin" name="metin" rows="1" maxlength="<?= MESAJ_MAX_UZUNLUK ?>" placeholder="Mesaj yaz…" required <?= $sohbet ? 'autofocus' : '' ?>><?= e($on_metin) ?></textarea>
                <button type="submit" class="sohbet-gonder" aria-label="Gönder"><i class="ph-light ph-arrow-up" aria-hidden="true"></i></button>
            </form>
        <?php endif; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
