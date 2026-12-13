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
    'vasita'      => 'Vasıta',
    'spor'        => 'Spor & Hobi',
    'diger'       => 'Diğer',
];

// Ana kategori → alt kategoriler. İlanda 'alt_kategori' alanında anahtar tutulur.
const ALT_KATEGORILER = [
    'kitap' => [
        'ders-kitabi'   => 'Ders Kitabı',
        'ders-notu'     => 'Ders Notu',
        'sinav'         => 'Sınav Hazırlık',
        'roman'         => 'Roman & Edebiyat',
        'yabanci-dil'   => 'Yabancı Dil',
    ],
    'elektronik' => [
        'telefon'       => 'Telefon',
        'bilgisayar'    => 'Bilgisayar',
        'tablet'        => 'Tablet',
        'ses'           => 'Kulaklık & Ses',
        'oyun'          => 'Oyun & Konsol',
        'aksesuar'      => 'Aksesuar',
    ],
    'ev' => [
        'mobilya'       => 'Mobilya',
        'mutfak'        => 'Mutfak',
        'beyaz-esya'    => 'Küçük Ev Aletleri',
        'aydinlatma'    => 'Aydınlatma',
        'dekorasyon'    => 'Dekorasyon',
        'yatak'         => 'Yatak & Tekstil',
    ],
    'giyim' => [
        'kadin'         => 'Kadın',
        'erkek'         => 'Erkek',
        'ayakkabi'      => 'Ayakkabı',
        'canta'         => 'Çanta & Aksesuar',
    ],
    'vasita' => [
        'otomobil'      => 'Otomobil',
        'motosiklet'    => 'Motosiklet',
        'scooter'       => 'Elektrikli Scooter',
        'bisiklet'      => 'Bisiklet',
    ],
    'spor' => [
        'fitness'       => 'Fitness',
        'kamp'          => 'Kamp & Outdoor',
        'muzik'         => 'Müzik Aletleri',
        'kirtasiye'     => 'Kırtasiye & Sanat',
    ],
    'diger' => [
        'bilet'         => 'Bilet & Etkinlik',
        'diger'         => 'Diğer',
    ],
];

// Kategori ikonları (Phosphor Icons, light ağırlık: https://phosphoricons.com)
// Anahtar: ana kategori ya da "ana/alt"
const KATEGORI_IKONLARI = [
    'kitap' => 'books', 'elektronik' => 'devices', 'ev' => 'armchair', 'giyim' => 't-shirt',
    'vasita' => 'car-simple', 'spor' => 'basketball', 'diger' => 'squares-four',

    'kitap/ders-kitabi' => 'book', 'kitap/ders-notu' => 'notebook', 'kitap/sinav' => 'exam',
    'kitap/roman' => 'book-open-text', 'kitap/yabanci-dil' => 'translate',
    'elektronik/telefon' => 'device-mobile', 'elektronik/bilgisayar' => 'laptop', 'elektronik/tablet' => 'device-tablet',
    'elektronik/ses' => 'headphones', 'elektronik/oyun' => 'game-controller', 'elektronik/aksesuar' => 'plug',
    'ev/mobilya' => 'armchair', 'ev/mutfak' => 'cooking-pot', 'ev/beyaz-esya' => 'fan',
    'ev/aydinlatma' => 'lamp', 'ev/dekorasyon' => 'flower-tulip', 'ev/yatak' => 'bed',
    'giyim/kadin' => 'dress', 'giyim/erkek' => 'shirt-folded', 'giyim/ayakkabi' => 'sneaker', 'giyim/canta' => 'handbag',
    'vasita/otomobil' => 'car', 'vasita/motosiklet' => 'motorcycle', 'vasita/scooter' => 'scooter', 'vasita/bisiklet' => 'bicycle',
    'spor/fitness' => 'barbell', 'spor/kamp' => 'tent', 'spor/muzik' => 'guitar', 'spor/kirtasiye' => 'pencil-simple',
    'diger/bilet' => 'ticket', 'diger/diger' => 'package',
];

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/ai.php';
require_once __DIR__ . '/topluluk.php';
require_once __DIR__ . '/sohbet.php';
require_once __DIR__ . '/veri.php';

// Veri klasörleri yoksa oluştur
foreach ([DATA_DIR, ILAN_DIR, SOHBET_DIR] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
}

// Yeni kurulum (henüz hiç kullanıcı dosyası yok): deneme hesapları ve örnek ilanlarla başla.
// Ayrıntılar ve giriş bilgileri: tools/ornek-veri.php ve README "Deneme hesapları".
if (!is_file(USERS_FILE) && is_file(ROOT_DIR . '/tools/ornek-veri.php')) {
    require_once ROOT_DIR . '/tools/ornek-veri.php';
    ornek_veri_yukle();
}
