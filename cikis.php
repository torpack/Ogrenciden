<?php
require __DIR__ . '/includes/init.php';

$_SESSION = [];
session_destroy();
session_start();
flash('basari', 'Çıkış yaptınız.');
yonlendir('index.php');
