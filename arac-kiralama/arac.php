<?php
require 'inc/fonksiyonlar.php';

$arac = sorgu('SELECT * FROM araclar WHERE id = ? AND aktif = 1', [(int) girdi($_GET, 'id')])->fetch();
if (!$arac) {
    mesaj('hata', 'Aradığınız araç bulunamadı.');
    yonlendir('index.php');
}

$form = [];
$kaynak = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
foreach (['alis', 'iade', 'teslim_yeri', 'ad_soyad', 'telefon', 'eposta', 'notlar'] as $alan) {
    $form[$alan] = girdi($kaynak, $alan);
}
$hatalar = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();

    if ($h = tarih_hatasi($form['alis'], $form['iade'])) {
        $hatalar[] = $h;
    }
    if (!in_array($form['teslim_yeri'], TESLIM_YERLERI, true)) {
        $hatalar[] = 'Teslim yerini seçin.';
    }
    if (mb_strlen($form['ad_soyad']) < 5 || mb_strlen($form['ad_soyad']) > 100) {
        $hatalar[] = 'Adınızı ve soyadınızı yazın.';
    }
    $telefon = telefon_duzelt($form['telefon']);
    if (!$telefon) {
        $hatalar[] = 'Telefonu 05xx xxx xx xx biçiminde yazın.';
    }
    if (!filter_var($form['eposta'], FILTER_VALIDATE_EMAIL) || strlen($form['eposta']) > 120) {
        $hatalar[] = 'Geçerli bir e-posta adresi yazın.';
    }
    if (mb_strlen($form['notlar']) > 500) {
        $hatalar[] = 'Not en fazla 500 karakter olabilir.';
    }

    if (!$hatalar) {
        // Araç satırını kilitleyerek aynı anda gelen iki isteğin aynı günleri almasını önler.
        db()->beginTransaction();
        $guncel = sorgu('SELECT gunluk_fiyat FROM araclar WHERE id = ? AND aktif = 1 FOR UPDATE', [$arac['id']])->fetch();
        if (!$guncel || !arac_musait((int) $arac['id'], $form['alis'], $form['iade'])) {
            db()->rollBack();
            $hatalar[] = 'Araç bu tarihlerde dolu. Aşağıdaki dolu günlere bakıp başka bir tarih seçin.';
        } else {
            // Fiyat formdan değil, her zaman veritabanından hesaplanır.
            $gun = gun_sayisi($form['alis'], $form['iade']);
            $kod = strtoupper(bin2hex(random_bytes(4)));
            sorgu(
                'INSERT INTO rezervasyonlar (kod, arac_id, ad_soyad, telefon, eposta, teslim_yeri, alis_tarihi, iade_tarihi, gun, gunluk_fiyat, toplam, notlar)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                [$kod, $arac['id'], $form['ad_soyad'], $telefon, $form['eposta'], $form['teslim_yeri'], $form['alis'], $form['iade'],
                 $gun, $guncel['gunluk_fiyat'], $guncel['gunluk_fiyat'] * $gun, $form['notlar']]
            );
            db()->commit();
            $_SESSION['rezervasyon_kod'] = $kod;
            mesaj('tamam', 'Rezervasyon talebiniz alındı. Onay için sizi arayacağız.');
            yonlendir('rezervasyonum.php');
        }
    }
}

$dolu = sorgu(
    "SELECT alis_tarihi, iade_tarihi FROM rezervasyonlar
     WHERE arac_id = ? AND durum IN ('beklemede','onaylandi') AND iade_tarihi > CURDATE() ORDER BY alis_tarihi",
    [$arac['id']]
)->fetchAll();

$baslik = $arac['marka'] . ' ' . $arac['model'];
require 'inc/ust.php';
?>
<div class="sar detay">
  <section>
    <p class="geri"><a href="index.php#araclar">Tüm araçlar</a></p>
    <div class="resim buyuk"><?= arac_resmi($arac) ?></div>
    <?= plaka($arac['plaka']) ?>
    <h1><?= e($baslik) ?></h1>
    <p class="aciklama"><?= nl2br(e($arac['aciklama'])) ?></p>
    <dl class="bilgi">
      <div><dt>Sınıf</dt><dd><?= e($arac['kategori']) ?></dd></div>
      <div><dt>Model yılı</dt><dd><?= e($arac['yil']) ?></dd></div>
      <div><dt>Vites</dt><dd><?= e($arac['vites']) ?></dd></div>
      <div><dt>Yakıt</dt><dd><?= e($arac['yakit']) ?></dd></div>
      <div><dt>Koltuk</dt><dd><?= e($arac['koltuk']) ?></dd></div>
      <div><dt>Bagaj</dt><dd><?= e($arac['bagaj']) ?> litre</dd></div>
    </dl>
    <h2>Dolu günler</h2>
    <?php if ($dolu): ?>
      <ul class="dolu">
      <?php foreach ($dolu as $d): ?>
        <li><?= tarih($d['alis_tarihi']) ?> – <?= tarih($d['iade_tarihi']) ?></li>
      <?php endforeach ?>
      </ul>
      <p class="ipucu">Araç, iade günü yeniden teslim alınabilir.</p>
    <?php else: ?>
      <p>Bu aracın önümüzdeki bütün günleri boş.</p>
    <?php endif ?>
  </section>

  <aside>
    <form class="rezervasyon" method="post" data-tarihler data-fiyat="<?= e($arac['gunluk_fiyat']) ?>">
      <?= csrf_alani() ?>
      <p class="gunluk"><strong><?= para($arac['gunluk_fiyat']) ?></strong> / gün</p>
      <?php if ($hatalar): ?>
        <div class="mesaj hata" role="alert"><?= implode('<br>', array_map('e', $hatalar)) ?></div>
      <?php endif ?>
      <div class="ikili">
        <label>Alış tarihi <input type="date" name="alis" required min="<?= date('Y-m-d') ?>" value="<?= e($form['alis']) ?>"></label>
        <label>İade tarihi <input type="date" name="iade" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($form['iade']) ?>"></label>
      </div>
      <label>Teslim yeri
        <select name="teslim_yeri" required>
        <?php foreach (TESLIM_YERLERI as $y): ?>
          <option<?= $form['teslim_yeri'] === $y ? ' selected' : '' ?>><?= e($y) ?></option>
        <?php endforeach ?>
        </select>
      </label>
      <label>Ad soyad <input name="ad_soyad" required minlength="5" maxlength="100" autocomplete="name" value="<?= e($form['ad_soyad']) ?>"></label>
      <label>Telefon <input type="tel" name="telefon" required maxlength="20" autocomplete="tel" placeholder="05xx xxx xx xx" value="<?= e($form['telefon']) ?>"></label>
      <label>E-posta <input type="email" name="eposta" required maxlength="120" autocomplete="email" value="<?= e($form['eposta']) ?>"></label>
      <label>Not (isteğe bağlı) <textarea name="notlar" rows="2" maxlength="500"><?= e($form['notlar']) ?></textarea></label>
      <p class="toplam" data-toplam aria-live="polite">Toplam tutar için tarih seçin.</p>
      <button class="dugme">Rezervasyon yap</button>
      <p class="ipucu">Ödeme, aracı teslim alırken yapılır.</p>
    </form>
  </aside>
</div>
<?php require 'inc/alt.php';
