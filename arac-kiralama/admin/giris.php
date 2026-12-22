<?php
require '../inc/fonksiyonlar.php';
if (!empty($_SESSION['yonetici_id'])) {
    yonlendir('index.php');
}

$hata = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $y = sorgu('SELECT * FROM yoneticiler WHERE kullanici_adi = ?', [girdi($_POST, 'kullanici_adi')])->fetch();
    if ($y && password_verify((string) ($_POST['sifre'] ?? ''), $y['sifre_hash'])) {
        session_regenerate_id(true);
        $_SESSION['yonetici_id'] = $y['id'];
        $_SESSION['varsayilan_sifre'] = $_POST['sifre'] === 'admin123';
        yonlendir('index.php');
    }
    sleep(1); // şifre deneme saldırılarını yavaşlatır
    $hata = 'Kullanıcı adı veya şifre yanlış.';
}

$kok = '../'; $yonetim = true; $baslik = 'Yönetici girişi';
require '../inc/ust.php';
?>
<div class="sar dar">
  <h1>Yönetici girişi</h1>
  <?php if ($hata): ?><div class="mesaj hata" role="alert"><?= e($hata) ?></div><?php endif ?>
  <form method="post" class="kutu">
    <?= csrf_alani() ?>
    <label>Kullanıcı adı <input name="kullanici_adi" required autocomplete="username"></label>
    <label>Şifre <input type="password" name="sifre" required autocomplete="current-password"></label>
    <button class="dugme">Giriş yap</button>
  </form>
</div>
<?php require '../inc/alt.php';
