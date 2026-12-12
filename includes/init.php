<?php
// Her sayfanın en başında çağrılır: oturum, sabitler ve yardımcı fonksiyonlar.

declare(strict_types=1);

date_default_timezone_set('Europe/Istanbul');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('ROOT_DIR', dirname(__DIR__));
define('DATA_DIR', ROOT_DIR . '/data');
define('USERS_FILE', DATA_DIR . '/users.json');
define('ILAN_DIR', DATA_DIR . '/ilanlar');

const SITE_ADI = 'Öğrenciden';

const KATEGORILER = [
    'kitap'       => 'Kitap & Ders Notu',
    'elektronik'  => 'Elektronik',
    'ev'          => 'Ev & Yurt Eşyası',
    'giyim'       => 'Giyim',
    'diger'       => 'Diğer',
];

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/ai.php';
require_once __DIR__ . '/topluluk.php';

// Veri klasörleri yoksa oluştur
foreach ([DATA_DIR, ILAN_DIR] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
}
