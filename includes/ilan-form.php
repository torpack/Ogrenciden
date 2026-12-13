<?php
/**
 * İlan verme ve düzenleme sayfalarının ortak formu.
 * @var array  $v                 formdaki değerler (baslik, aciklama, fiyat, kategori "ana/alt")
 * @var array  $hatalar
 * @var string $gonder_metni      gönder butonunun yazısı
 * @var string $vazgec_url
 * @var array  $mevcut_gorseller  (düzenlemede) ilanın kayıtlı fotoğrafları
 * @var string $ilan_id           (düzenlemede)
 */
$mevcut_gorseller ??= [];
$duzenleme = isset($ilan_id);
?>
<form method="post" enctype="multipart/form-data" class="form">
    <?= csrf_alan() ?>

    <section class="form-bolum">
        <div class="form-bolum-baslik"><span class="adim">1</span><h2>Temel Bilgiler</h2></div>
        <label class="alan">İlan Başlığı
            <input type="text" name="baslik" maxlength="100" value="<?= e($v['baslik']) ?>" placeholder="Örn. Calculus 8. baskı, temiz" required>
        </label>
        <div class="alan-cift">
            <label class="alan">Kategori
                <select name="kategori" required>
                    <option value="">Seçin…</option>
                    <?php foreach (KATEGORILER as $anahtar => $isim): ?>
                        <optgroup label="<?= e($isim) ?>">
                            <?php foreach (ALT_KATEGORILER[$anahtar] as $alt => $alt_isim): $deger = $anahtar . '/' . $alt; ?>
                                <option value="<?= e($deger) ?>" <?= $v['kategori'] === $deger ? 'selected' : '' ?>><?= e($alt_isim) ?></option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="alan">Fiyat
                <span class="girdi-ek">
                    <input type="text" name="fiyat" inputmode="decimal" value="<?= e($v['fiyat']) ?>" placeholder="0" required>
                    <span>₺</span>
                </span>
                <small>Ücretsiz vermek için 0 yazın.</small>
            </label>
        </div>
    </section>

    <section class="form-bolum">
        <div class="form-bolum-baslik"><span class="adim">2</span><h2>Açıklama</h2></div>
        <label class="alan">Ürünü anlatın
            <textarea name="aciklama" rows="7" placeholder="Durumu, kullanım süresi, teslim yeri…" required><?= e($v['aciklama']) ?></textarea>
        </label>
    </section>

    <section class="form-bolum">
        <div class="form-bolum-baslik"><span class="adim">3</span><h2>Fotoğraflar</h2></div>

        <?php if ($mevcut_gorseller): ?>
            <p class="ipucu">Kapak yapmak istediğin fotoğrafı seç, istemediklerini çöp kutusuyla işaretle.</p>
            <div class="mevcut-gorseller">
                <?php foreach ($mevcut_gorseller as $i => $ad): ?>
                    <div class="mevcut-gorsel">
                        <img src="<?= e(gorsel_url($ilan_id, $ad)) ?>" alt="Fotoğraf <?= $i + 1 ?>">
                        <label class="mg-kapak">
                            <input type="radio" name="kapak" value="<?= e($ad) ?>" <?= $i === 0 ? 'checked' : '' ?>>
                            <span>Kapak</span>
                        </label>
                        <label class="mg-sil" title="Kaldır">
                            <input type="checkbox" name="sil[]" value="<?= e($ad) ?>">
                            <i class="ph-light ph-trash" aria-hidden="true"></i>
                            <span class="gizli">Fotoğraf <?= $i + 1 ?>'i kaldır</span>
                        </label>
                        <span class="mg-silinecek">Kaldırılacak</span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <label class="yukleme-alani" for="gorsel-input">
            <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 16V4m0 0-4 4m4-4 4 4"/><path d="M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
            <strong><?= $mevcut_gorseller ? 'Yeni fotoğraf eklemek için tıklayın' : 'Fotoğraf seçmek için tıklayın' ?></strong>
            <span>Toplam en fazla <?= GORSEL_MAX_ADET ?> fotoğraf · her biri en çok 5 MB · JPG, PNG, WEBP, GIF</span>
            <span><?= $mevcut_gorseller ? 'Yeni fotoğraflar mevcutların sonuna eklenir.' : 'İlk fotoğraf kapak olarak kullanılır.' ?></span>
        </label>
        <input type="file" name="gorseller[]" id="gorsel-input" class="gizli-dosya" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
        <div id="gorsel-onizleme" class="gorsel-onizleme"<?= $mevcut_gorseller ? ' data-etiket="Yeni"' : '' ?>></div>
        <?php if ($hatalar): ?>
            <p class="ipucu">Güvenlik nedeniyle <?= $duzenleme ? 'yeni ' : '' ?>fotoğrafları yeniden seçmeniz gerekir.</p>
        <?php endif; ?>
    </section>

    <div class="form-alt">
        <a href="<?= e($vazgec_url) ?>" class="btn btn-cizgi">Vazgeç</a>
        <button type="submit" class="btn btn-altin btn-buyuk"><?= e($gonder_metni) ?></button>
    </div>
</form>
