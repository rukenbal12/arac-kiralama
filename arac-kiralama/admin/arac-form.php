<?php
require '../inc/fonksiyonlar.php';
yonetici_gerekli();

$id = (int) girdi($_GET, 'id');
$a = ['marka' => '', 'model' => '', 'yil' => date('Y'), 'plaka' => '', 'kategori' => 'Ekonomik', 'vites' => 'Manuel', 'yakit' => 'Benzin',
      'koltuk' => 5, 'bagaj' => 400, 'gunluk_fiyat' => '', 'aciklama' => '', 'resim' => ''];
if ($id) {
    $a = sorgu('SELECT * FROM araclar WHERE id = ?', [$id])->fetch();
    if (!$a) {
        mesaj('hata', 'Araç bulunamadı.');
        yonlendir('araclar.php');
    }
}
$hatalar = [];

/** Yüklenen fotoğrafı doğrular ve kaydeder. [yol, hata] döndürür. */
function resim_kaydet(array $d): array
{
    if ($d['error'] === UPLOAD_ERR_INI_SIZE || $d['size'] > 5 * 1024 * 1024) {
        return [null, 'Fotoğraf en fazla 5 MB olabilir.'];
    }
    if ($d['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Fotoğraf yüklenemedi, tekrar deneyin.'];
    }
    // Uzantıya değil, dosyanın gerçek içeriğine bakılır.
    $uzantilar = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $tur = (new finfo(FILEINFO_MIME_TYPE))->file($d['tmp_name']);
    if (!isset($uzantilar[$tur]) || !getimagesize($d['tmp_name'])) {
        return [null, 'Fotoğraf JPG, PNG veya WEBP olmalı.'];
    }
    $yol = 'yuklenen/' . bin2hex(random_bytes(8)) . '.' . $uzantilar[$tur];
    if (!@move_uploaded_file($d['tmp_name'], '../resimler/' . $yol)) {
        return [null, 'Fotoğraf kaydedilemedi: resimler/yuklenen klasörüne yazma izni verin (BENIOKU.md dosyasında anlatılıyor).'];
    }
    return [$yol, null];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST) { // dosya, PHP'nin post_max_size sınırını aşınca form boş gelir
        mesaj('hata', 'Dosya çok büyük. En fazla 5 MB yükleyin.');
        yonlendir('araclar.php');
    }
    csrf_kontrol();
    foreach (['marka', 'model', 'yil', 'plaka', 'kategori', 'vites', 'yakit', 'koltuk', 'bagaj', 'gunluk_fiyat', 'aciklama'] as $alan) {
        $a[$alan] = girdi($_POST, $alan);
    }
    $a['plaka'] = strtoupper(preg_replace('/\s+/', ' ', $a['plaka']));

    if ($a['marka'] === '' || mb_strlen($a['marka']) > 50 || $a['model'] === '' || mb_strlen($a['model']) > 80) {
        $hatalar[] = 'Marka ve modeli yazın.';
    }
    if (!preg_match('/^\d{2} ?[A-Z]{1,3} ?\d{2,5}$/', $a['plaka'])) {
        $hatalar[] = 'Plakayı 21 ABC 123 biçiminde yazın.';
    } elseif (sorgu('SELECT id FROM araclar WHERE plaka = ? AND id <> ?', [$a['plaka'], $id])->fetch()) {
        $hatalar[] = 'Bu plaka başka bir araçta kayıtlı.';
    }
    if (!in_array($a['kategori'], KATEGORILER, true) || !in_array($a['vites'], VITESLER, true) || !in_array($a['yakit'], YAKITLAR, true)) {
        $hatalar[] = 'Sınıf, vites ve yakıtı listeden seçin.';
    }
    $aralik = fn($d, $en_az, $en_cok) => filter_var($d, FILTER_VALIDATE_INT, ['options' => ['min_range' => $en_az, 'max_range' => $en_cok]]) !== false;
    if (!$aralik($a['yil'], 1990, date('Y') + 1)) {
        $hatalar[] = 'Model yılını kontrol edin.';
    }
    if (!$aralik($a['koltuk'], 1, 60) || !$aralik($a['bagaj'], 0, 20000)) {
        $hatalar[] = 'Koltuk ve bagaj değerlerini kontrol edin.';
    }
    if (!is_numeric($a['gunluk_fiyat']) || $a['gunluk_fiyat'] <= 0 || $a['gunluk_fiyat'] > 1000000) {
        $hatalar[] = 'Günlük fiyat sıfırdan büyük bir sayı olmalı.';
    }

    $eski = $a['resim'];
    $dosya = $_FILES['resim'] ?? null;
    $dosyaVar = $dosya && $dosya['error'] !== UPLOAD_ERR_NO_FILE;
    if (!$dosyaVar && $eski === '') {
        $hatalar[] = 'Araç için bir fotoğraf seçin.';
    }
    if (!$hatalar && $dosyaVar) {
        [$yol, $h] = resim_kaydet($dosya);
        $h ? $hatalar[] = $h : $a['resim'] = $yol;
    }

    if (!$hatalar) {
        $degerler = [$a['marka'], $a['model'], $a['yil'], $a['plaka'], $a['kategori'], $a['vites'], $a['yakit'], $a['koltuk'], $a['bagaj'], $a['gunluk_fiyat'], $a['aciklama'], $a['resim']];
        if ($id) {
            sorgu('UPDATE araclar SET marka=?, model=?, yil=?, plaka=?, kategori=?, vites=?, yakit=?, koltuk=?, bagaj=?, gunluk_fiyat=?, aciklama=?, resim=? WHERE id=?', array_merge($degerler, [$id]));
            if ($eski !== $a['resim'] && strpos($eski, 'yuklenen/') === 0) {
                @unlink('../resimler/' . $eski);
            }
        } else {
            sorgu('INSERT INTO araclar (marka, model, yil, plaka, kategori, vites, yakit, koltuk, bagaj, gunluk_fiyat, aciklama, resim) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)', $degerler);
        }
        mesaj('tamam', $a['marka'] . ' ' . $a['model'] . ' kaydedildi.');
        yonlendir('araclar.php');
    }
}

$secim = function (string $ad, string $etiket, array $secenekler) use ($a) {
    echo '<label>' . $etiket . ' <select name="' . $ad . '">';
    foreach ($secenekler as $s) {
        echo '<option' . ($a[$ad] === $s ? ' selected' : '') . '>' . e($s) . '</option>';
    }
    echo '</select></label>';
};

$kok = '../'; $yonetim = true; $baslik = $id ? 'Aracı düzenle' : 'Yeni araç';
require '../inc/ust.php';
?>
<div class="sar dar">
  <h1><?= $baslik ?></h1>
  <?php if ($hatalar): ?><div class="mesaj hata" role="alert"><?= implode('<br>', array_map('e', $hatalar)) ?></div><?php endif ?>
  <form method="post" enctype="multipart/form-data" class="kutu">
    <?= csrf_alani() ?>
    <?php if ($a['resim']): ?><div class="resim"><?= arac_resmi($a, '../') ?></div><?php endif ?>
    <label>Fotoğraf<?= $a['resim'] ? ' (değiştirmek istemiyorsanız boş bırakın)' : '' ?>
      <input type="file" name="resim" accept="image/jpeg,image/png,image/webp"></label>
    <div class="ikili">
      <label>Marka <input name="marka" required maxlength="50" value="<?= e($a['marka']) ?>"></label>
      <label>Model <input name="model" required maxlength="80" value="<?= e($a['model']) ?>"></label>
      <label>Plaka <input name="plaka" required maxlength="15" placeholder="21 ABC 123" value="<?= e($a['plaka']) ?>"></label>
      <label>Günlük fiyat (₺) <input type="number" name="gunluk_fiyat" required min="1" step="0.01" value="<?= e($a['gunluk_fiyat']) ?>"></label>
      <label>Model yılı <input type="number" name="yil" required min="1990" max="<?= date('Y') + 1 ?>" value="<?= e($a['yil']) ?>"></label>
      <?php $secim('kategori', 'Sınıf', KATEGORILER); $secim('vites', 'Vites', VITESLER); $secim('yakit', 'Yakıt', YAKITLAR) ?>
      <label>Koltuk <input type="number" name="koltuk" required min="1" max="60" value="<?= e($a['koltuk']) ?>"></label>
      <label>Bagaj (litre) <input type="number" name="bagaj" required min="0" max="20000" value="<?= e($a['bagaj']) ?>"></label>
    </div>
    <label>Açıklama <textarea name="aciklama" rows="3"><?= e($a['aciklama']) ?></textarea></label>
    <div class="yan-yana"><button class="dugme">Aracı kaydet</button><a class="dugme ikinci" href="araclar.php">Vazgeç</a></div>
  </form>
</div>
<?php require '../inc/alt.php';
