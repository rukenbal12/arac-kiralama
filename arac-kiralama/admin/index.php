<?php
require '../inc/fonksiyonlar.php';
yonetici_gerekli();

// Hangi durumdan hangisine geçilebilir
const GECISLER = [
    'onaylandi'  => ['beklemede'],
    'tamamlandi' => ['onaylandi'],
    'iptal'      => ['beklemede', 'onaylandi'],
];

$suz = girdi($_GET, 'durum');
if (!isset(DURUMLAR[$suz])) {
    $suz = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $yeni = girdi($_POST, 'yeni_durum');
    if (isset(GECISLER[$yeni])) {
        $yer = implode(',', array_fill(0, count(GECISLER[$yeni]), '?'));
        $s = sorgu(
            "UPDATE rezervasyonlar SET durum = ? WHERE id = ? AND durum IN ($yer)",
            array_merge([$yeni, (int) girdi($_POST, 'id')], GECISLER[$yeni])
        );
        $s->rowCount()
            ? mesaj('tamam', 'Rezervasyon güncellendi: ' . DURUMLAR[$yeni] . '.')
            : mesaj('hata', 'Bu rezervasyonun durumu bu arada değişmiş.');
    }
    yonlendir('index.php' . ($suz ? '?durum=' . $suz : ''));
}

$bugun = date('Y-m-d');
$sayi = sorgu(
    "SELECT COALESCE(SUM(durum = 'beklemede'), 0) bekleyen,
            COALESCE(SUM(durum = 'onaylandi' AND alis_tarihi = ?), 0) teslim,
            COALESCE(SUM(durum = 'onaylandi' AND iade_tarihi = ?), 0) iade,
            COALESCE(SUM(CASE WHEN durum IN ('onaylandi','tamamlandi') AND alis_tarihi BETWEEN ? AND ? THEN toplam END), 0) ciro
     FROM rezervasyonlar",
    [$bugun, $bugun, date('Y-m-01'), date('Y-m-t')]
)->fetch();

$liste = sorgu(
    'SELECT r.*, a.marka, a.model, a.plaka FROM rezervasyonlar r JOIN araclar a ON a.id = r.arac_id'
    . ($suz ? ' WHERE r.durum = ?' : '') . " ORDER BY r.durum = 'beklemede' DESC, r.alis_tarihi DESC, r.id DESC",
    $suz ? [$suz] : []
)->fetchAll();

$kok = '../'; $yonetim = true; $baslik = 'Rezervasyonlar';
require '../inc/ust.php';
?>
<div class="sar">
  <?php mesaj_goster() ?>
  <?php if (!empty($_SESSION['varsayilan_sifre'])): ?>
    <div class="mesaj uyari">Hâlâ varsayılan şifreyi kullanıyorsunuz. <a href="sifre.php">Şifreyi değiştirin</a></div>
  <?php endif ?>
  <h1>Rezervasyonlar</h1>
  <dl class="sayilar">
    <div><dt>Onay bekleyen</dt><dd><?= $sayi['bekleyen'] ?></dd></div>
    <div><dt>Bugün teslim edilecek</dt><dd><?= $sayi['teslim'] ?></dd></div>
    <div><dt>Bugün iade alınacak</dt><dd><?= $sayi['iade'] ?></dd></div>
    <div><dt>Bu ayın geliri</dt><dd><?= para($sayi['ciro']) ?></dd></div>
  </dl>
  <div class="suzgec"><nav aria-label="Duruma göre süz">
    <a href="index.php"<?= $suz === '' ? ' aria-current="true"' : '' ?>>Tümü</a>
    <?php foreach (DURUMLAR as $d => $ad): ?>
      <a href="?durum=<?= $d ?>"<?= $suz === $d ? ' aria-current="true"' : '' ?>><?= $ad ?></a>
    <?php endforeach ?>
  </nav></div>

  <?php if (!$liste): ?>
    <p class="bos">Burada henüz rezervasyon yok.</p>
  <?php else: ?>
  <div class="tablo"><table>
    <thead><tr><th>Müşteri</th><th>Araç</th><th>Tarih</th><th class="sag">Tutar</th><th>Durum</th><th>İşlem</th></tr></thead>
    <tbody>
    <?php foreach ($liste as $r): ?>
      <tr>
        <td><b><?= e($r['ad_soyad']) ?></b><br><a href="tel:+90<?= e($r['telefon']) ?>"><?= e(telefon_yaz($r['telefon'])) ?></a><br><small><?= e($r['eposta']) ?></small>
          <?php if ($r['notlar'] !== ''): ?><br><small>Not: <?= e($r['notlar']) ?></small><?php endif ?></td>
        <td><?= e($r['marka'] . ' ' . $r['model']) ?><br><?= plaka($r['plaka']) ?></td>
        <td><?= tarih($r['alis_tarihi'], false) ?> – <?= tarih($r['iade_tarihi']) ?><br><small><?= e($r['teslim_yeri']) ?>, kod <?= e($r['kod']) ?></small></td>
        <td class="sag"><b><?= para($r['toplam']) ?></b><br><small><?= e($r['gun']) ?> gün × <?= para($r['gunluk_fiyat']) ?></small></td>
        <td><span class="durum <?= e($r['durum']) ?>"><?= DURUMLAR[$r['durum']] ?></span></td>
        <td><form method="post" class="yan-yana"><?= csrf_alani() ?><input type="hidden" name="id" value="<?= e($r['id']) ?>">
          <?php if ($r['durum'] === 'beklemede'): ?><button class="dugme kucuk" name="yeni_durum" value="onaylandi">Onayla</button><?php endif ?>
          <?php if ($r['durum'] === 'onaylandi'): ?><button class="dugme kucuk" name="yeni_durum" value="tamamlandi">Tamamla</button><?php endif ?>
          <?php if (in_array($r['durum'], GECISLER['iptal'], true)): ?><button class="dugme kucuk ikinci" name="yeni_durum" value="iptal" data-onay="Bu rezervasyon iptal edilsin mi?">İptal et</button><?php endif ?>
        </form></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table></div>
  <?php endif ?>
</div>
<?php require '../inc/alt.php';
