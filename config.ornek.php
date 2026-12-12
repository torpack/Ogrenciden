<?php
/**
 * Yerel ayarlar — bu dosyayı "config.local.php" adıyla kopyalayıp doldurun.
 * config.local.php git'e eklenmez; API anahtarınızı asla paylaşmayın.
 *
 * Ücretsiz Gemini API anahtarı: https://aistudio.google.com/apikey
 */
return [
    'gemini_api_key' => '',

    // Ücretsiz katmanda görsel destekli model. Google Arama ücretsiz katmanda kapalı olabilir;
    // o durumda değerlendirme internet araştırması olmadan yapılır.
    'gemini_model'   => 'gemini-3.5-flash-lite',

    // false yapılırsa internet araştırması hiç denenmez (sadece görsel + ilan bilgisine göre değerlendirir)
    'gemini_arama'   => true,
];
