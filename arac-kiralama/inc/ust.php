<?php /** Sayfa üstü. $baslik zorunlu; yönetim sayfalarında $kok = '../' ve $yonetim = true. */
$kok = $kok ?? '';
$yonetim = $yonetim ?? false;
$sayfa = basename($_SERVER['SCRIPT_NAME']);
$link = function (string $adres, string $ad) use ($sayfa) {
    echo '<a href="' . $adres . '"' . ($sayfa === basename($adres) ? ' aria-current="page"' : '') . '>' . $ad . '</a>';
};
?>
<!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($baslik) ?> | <?= e(FIRMA_ADI) ?></title>
<link rel="stylesheet" href="<?= $kok ?>assets/stil.css">
<script src="<?= $kok ?>assets/uygulama.js" defer></script>
</head>
<body class="<?= $yonetim ? 'yonetim' : 'site' ?>">
<header class="ust">
  <div class="sar">
    <a class="logo" href="<?= $kok ?>index.php"><?= e(FIRMA_ADI) ?></a>
    <nav aria-label="Ana menü">
    <?php if ($yonetim && !empty($_SESSION['yonetici_id'])): ?>
      <?php $link('index.php', 'Rezervasyonlar'); $link('araclar.php', 'Araçlar'); $link('sifre.php', 'Şifre'); ?>
      <form method="post" action="cikis.php"><?= csrf_alani() ?><button class="metin">Çıkış</button></form>
    <?php elseif (!$yonetim): ?>
      <?php $link('index.php', 'Araçlar'); $link('rezervasyonum.php', 'Rezervasyonum'); ?>
    <?php endif ?>
    </nav>
  </div>
</header>
<main>
