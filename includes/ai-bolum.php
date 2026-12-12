<?php
/**
 * İlan detayındaki "AI Değerlendirmesi" bölümü.
 * @var array $ilan
 * @var ?array $ben
 */
$ai = $ilan['ai'] ?? null;
if (!$ai) return;

/** 1-5 arası puanı yıldız olarak çizer */
$yildizlar = function (int $puan): string {
    $html = '<span class="yildizlar" role="img" aria-label="5 üzerinden ' . $puan . ' yıldız">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<span class="yildiz' . ($i <= $puan ? ' dolu' : '') . '">★</span>';
    }
    return $html . '</span>';
};

$PUAN_ADLARI = [1 => 'Zayıf', 2 => 'Vasat', 3 => 'İyi', 4 => 'Çok iyi', 5 => 'Mükemmel'];
?>
<section class="ai-bolum" id="ai">
    <div class="sekme-baslik">
        <span class="aktif"><span class="ai-isaret">✦</span> AI Değerlendirmesi</span>
    </div>

    <?php if (in_array($ai['durum'], ['bekliyor', 'calisiyor'], true)): ?>
        <div class="ai-bekliyor" id="ai-bekliyor" data-id="<?= e($ilan['id']) ?>">
            <span class="ai-donen"></span>
            <div>
                <strong>Yapay zeka bu ilanı inceliyor…</strong>
                <p>Ürün internette araştırılıyor, fotoğraflar ve fiyat değerlendiriliyor. Sayfa hazır olunca kendiliğinden yenilenecek.</p>
            </div>
        </div>

    <?php elseif ($ai['durum'] === 'hata'): ?>
        <div class="ai-hata">
            <strong>AI değerlendirmesi şu an yapılamadı.</strong>
            <?php if (admin_mi($ben)): ?>
                <p class="soluk kucuk">Yönetici notu: <?= e($ai['hata'] ?? 'bilinmeyen hata') ?></p>
            <?php endif; ?>
        </div>

    <?php elseif ($ai['durum'] === 'hazir'): ?>
        <div class="ai-icerik">
            <div class="ai-puanlar">
                <?php foreach ([
                    ['Ürün Durumu', 'durum_puani', 'durum_yorumu'],
                    ['Fiyat / Piyasa', 'fiyat_puani', 'fiyat_yorumu'],
                    ['Alınabilirlik', 'alinabilirlik_puani', 'alinabilirlik_yorumu'],
                ] as [$etiket, $puan_alani, $yorum_alani]): $p = (int)$ai[$puan_alani]; ?>
                    <div class="ai-puan">
                        <div class="ai-puan-ust">
                            <span class="ai-puan-etiket"><?= e($etiket) ?></span>
                            <span class="ai-puan-ad"><?= e($PUAN_ADLARI[$p] ?? '') ?></span>
                        </div>
                        <?= $yildizlar($p) ?>
                        <p><?= e($ai[$yorum_alani]) ?></p>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($ai['ozet'] !== '' || $ai['piyasa_fiyat_araligi'] !== ''): ?>
                <div class="ai-ozet">
                    <?php if ($ai['ozet'] !== ''): ?><p><?= e($ai['ozet']) ?></p><?php endif; ?>
                    <?php if ($ai['piyasa_fiyat_araligi'] !== ''): ?>
                        <div class="ai-piyasa">
                            <span>Tahmini ikinci el piyasa</span>
                            <strong><?= e($ai['piyasa_fiyat_araligi']) ?></strong>
                            <span>İlan fiyatı: <?= e(fiyat_goster($ilan)) ?></span>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="ai-tanitim">
                <h3><?= e($ai['urun_adi'] !== '' ? $ai['urun_adi'] : 'Ürün Hakkında') ?></h3>
                <?php foreach (preg_split('/\n\s*\n/', $ai['tanitim']) ?: [] as $paragraf): ?>
                    <?php if (trim($paragraf) !== ''): ?><p><?= nl2br(e(trim($paragraf))) ?></p><?php endif; ?>
                <?php endforeach; ?>
            </div>

            <?php if (!empty($ai['kaynaklar'])): ?>
                <div class="ai-kaynaklar">
                    <span>Araştırma kaynakları:</span>
                    <?php foreach ($ai['kaynaklar'] as $kay): ?>
                        <?php if (preg_match('#^https?://#i', $kay['url'])): ?>
                            <a href="<?= e($kay['url']) ?>" target="_blank" rel="noopener nofollow"><?= e($kay['baslik']) ?></a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <p class="ai-uyari">
                Bu değerlendirme yapay zeka tarafından otomatik oluşturulmuştur ve hatalı olabilir.
                <?php if (empty($ai['internet'])): ?>İnternet araştırması yapılamadığı için fiyat yorumu modelin genel bilgisine dayanır.<?php endif; ?>
                <?php if (empty($ai['gorsel_sayisi'])): ?>İlanda incelenebilen fotoğraf olmadığı için ürün durumu sadece açıklamaya göre puanlandı.<?php endif; ?>
                Satın almadan önce ürünü mutlaka kendiniz inceleyin.
            </p>
        </div>
    <?php endif; ?>
</section>
