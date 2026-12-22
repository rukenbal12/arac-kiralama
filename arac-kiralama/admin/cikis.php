<?php
require '../inc/fonksiyonlar.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $_SESSION = [];
    session_regenerate_id(true);
}
yonlendir('giris.php');
