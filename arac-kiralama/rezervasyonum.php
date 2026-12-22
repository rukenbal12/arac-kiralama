<?php
require 'inc/fonksiyonlar.php';

$form = ['kod' => '', 'telefon' => ''];
$hata = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $islem = girdi($_POST, 'islem');

    if ($islem === 'iptal' && !empty($_SESSION['rezervasyon_kod'])) {
        $s = sorgu(
            "UPDATE rezervasyonlar SET durum = 'iptal'
             WHERE kod = ? AND durum IN ('beklemede','onaylandi') AND alis_tarihi > ?",
            [$_SESSION['rezervasyon_kod'], date('Y-m-d')]
        );
        $s->rowCount()
            ? mesaj('tamam', 'Rezervasyonunuz iptal edildi.')
            : mesaj('hata', 'Bu rezervasyon artık siteden iptal edilemiyor. Bizi arayın.');
        yonlendir('rezervasyonum.php');
    }
    if ($islem === 'kapat') {
        unset($_SESSION['rezervasyon_kod']);
        yonlendir('rezervasyonum.php');
    }

    $form = ['kod' => strtoupper(girdi($_POST, 'kod')), 'telefon' => girdi($_POST, 'telefon')];
    $bulunan = sorgu('SELECT kod FROM rezervasyonlar WHERE kod = ? AND telefon = ?', [$form['kod'], telefon_duzelt($form['telefon']) ?? ''])->fetch();
    if ($bulunan) {
        $_SESSION['rezervasyon_kod'] = $bulunan['kod'];
        yonlendir('rezervasyonum.php');
    }
    $hata = 'Bu kod ve telefonla eşleşen rezervasyon yok. Bilgileri kontrol edin.';
}

$r = null;
if (!$hata && !empty($_SESSION['rezervasyon_kod'])) {
    $r = sorgu(
        'SELECT r.*, a.marka, a.model, a.plaka, a.resim FROM rezervasyonlar r JOIN araclar a ON a.id = r.arac_id WHERE r.kod = ?',
        [$_SESSION['rezervasyon_kod']]
    )->fetch();
}

$baslik = 'Rezervasyonum';
require 'inc/ust.php';
?>
<div class="sar dar">
  <?php mesaj_goster() ?>
  <?php if ($r): ?>
    <h1>Rezervasyon <?= e($r['kod']) ?></h1>
    <p>Bu kodu not edin; rezervasyonunuza kod ve telefon numaranızla tekrar ulaşabilirsiniz.</p>
    <div class="ozet">
      <div class="resim"><?= arac_resmi($r) ?></div>
      <div class="ic">
        <span class="durum <?= e($r['durum']) ?>"><?= DURUMLAR[$r['durum']] ?></span>
        <h2><?= e($r['marka'] . ' ' . $r['model']) ?></h2>
        <?= plaka($r['plaka']) ?>
        <dl class="satirlar">
          <div><dt>Ad soyad</dt><dd><?= e($r['ad_soyad']) ?></dd></div>
          <div><dt>Alış</dt><dd><?= tarih($r['alis_tarihi']) ?></dd></div>
          <div><dt>İade</dt><dd><?= tarih($r['iade_tarihi']) ?></dd></div>
          <div><dt>Teslim yeri</dt><dd><?= e($r['teslim_yeri']) ?></dd></div>
          <div><dt>Günlük fiyat</dt><dd><?= para($r['gunluk_fiyat']) ?></dd></div>
          <div class="son"><dt><?= e($r['gun']) ?> gün toplam</dt><dd><?= para($r['toplam']) ?></dd></div>
        </dl>
      </div>
    </div>
    <form method="post" class="yan-yana">
      <?= csrf_alani() ?>
      <?php if (in_array($r['durum'], ['beklemede', 'onaylandi'], true) && $r['alis_tarihi'] > date('Y-m-d')): ?>
        <button class="dugme tehlike" name="islem" value="iptal" data-onay="Rezervasyonunuz iptal edilsin mi?">Rezervasyonu iptal et</button>
      <?php endif ?>
      <button class="dugme ikinci" name="islem" value="kapat">Başka rezervasyon sorgula</button>
    </form>
  <?php else: ?>
    <h1>Rezervasyonunu bul</h1>
    <?php if ($hata): ?><div class="mesaj hata" role="alert"><?= e($hata) ?></div><?php endif ?>
    <form method="post" class="kutu">
      <?= csrf_alani() ?>
      <label>Rezervasyon kodu <input name="kod" required maxlength="8" autocomplete="off" value="<?= e($form['kod']) ?>"></label>
      <label>Telefon <input type="tel" name="telefon" required maxlength="20" autocomplete="tel" placeholder="05xx xxx xx xx" value="<?= e($form['telefon']) ?>"></label>
      <button class="dugme">Rezervasyonu göster</button>
    </form>
  <?php endif ?>
</div>
<?php require 'inc/alt.php';
