<?php
require '../inc/fonksiyonlar.php';
yonetici_gerekli();

$hata = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $yeni = (string) ($_POST['yeni'] ?? '');
    $hash = sorgu('SELECT sifre_hash FROM yoneticiler WHERE id = ?', [$_SESSION['yonetici_id']])->fetchColumn();
    if (!password_verify((string) ($_POST['eski'] ?? ''), (string) $hash)) {
        $hata = 'Şu anki şifre yanlış.';
    } elseif (strlen($yeni) < 8 || $yeni === 'admin123') {
        $hata = 'Yeni şifre en az 8 karakter olmalı ve varsayılan şifreden farklı olmalı.';
    } elseif ($yeni !== ($_POST['tekrar'] ?? '')) {
        $hata = 'Yeni şifreler birbiriyle aynı değil.';
    } else {
        sorgu('UPDATE yoneticiler SET sifre_hash = ? WHERE id = ?', [password_hash($yeni, PASSWORD_DEFAULT), $_SESSION['yonetici_id']]);
        unset($_SESSION['varsayilan_sifre']);
        mesaj('tamam', 'Şifreniz değişti.');
        yonlendir('index.php');
    }
}
$kok = '../'; $yonetim = true; $baslik = 'Şifre değiştir';
require '../inc/ust.php';
?>
<div class="sar dar">
  <h1>Şifre değiştir</h1>
  <?php if ($hata): ?><div class="mesaj hata" role="alert"><?= e($hata) ?></div><?php endif ?>
  <form method="post" class="kutu">
    <?= csrf_alani() ?>
    <label>Şu anki şifre <input type="password" name="eski" required autocomplete="current-password"></label>
    <label>Yeni şifre <input type="password" name="yeni" required minlength="8" autocomplete="new-password"></label>
    <label>Yeni şifre (tekrar) <input type="password" name="tekrar" required minlength="8" autocomplete="new-password"></label>
    <button class="dugme">Şifreyi değiştir</button>
  </form>
</div>
<?php require '../inc/alt.php';
