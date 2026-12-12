<?php
// İlan sayfası, AI değerlendirmesi bitene kadar bu adresi yoklar: ai-durum.php?id=<ilan_id>
require __DIR__ . '/includes/init.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$ilan = ilan_getir((string)($_GET['id'] ?? ''));
echo json_encode(['durum' => $ilan['ai']['durum'] ?? null]);
