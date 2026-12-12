<?php
/**
 * PHP'nin yerleşik sunucusu için yönlendirici (.htaccess'i okumaz):
 *   php -S 127.0.0.1:8000 router.php
 * data/, includes/, tools/ klasörlerini ve gizli dosyaları dışarıya kapatır.
 */
$yol = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');

if (preg_match('#^/(data|includes|tools)(/|$)#i', $yol) || preg_match('#/\.#', $yol) || in_array(basename($yol), ['router.php', 'config.local.php', 'config.ornek.php'], true)) {
    http_response_code(403);
    exit('Erişim engellendi.');
}

return false; // diğer her şeyi normal sun
