<?php
require '../inc/fonksiyonlar.php';
yonetici_gerekli();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_kontrol();
    $id = (int) girdi($_POST, 'id');
    if (girdi($_POST, 'islem') === 'durum') {
        sorgu('UPDATE araclar SET aktif = 1 - aktif WHERE id = ?', [$id]);
        mesaj('tamam', 'Aracın yayın durumu değişti.');
    } elseif (girdi($_POST, 'islem') === 'sil') {
        $a = sorgu('SELECT resim, (SELECT COUNT(*) FROM rezervasyonlar WHERE arac_id = araclar.id) adet FROM araclar WHERE id = ?', [$id])->fetch();
        if ($a && $a['adet'] > 0) {
            mesaj('hata', 'Bu aracın rezervasyon kaydı var, silinemez. Yerine yayından kaldırın.');
        } elseif ($a) {
            sorgu('DELETE FROM araclar WHERE id = ?', [$id]);
            if (strpos($a['resim'], 'yuklenen/') === 0) {
                @unlink('../resimler/' . $a['resim']);
            }
            mesaj('tamam', 'Araç silindi.');
        }
    }
    yonlendir('araclar.php');
}

$araclar = sorgu('SELECT * FROM araclar ORDER BY marka, model')->fetchAll();
$kok = '../'; $yonetim = true; $baslik = 'Araçlar';
require '../inc/ust.php';
?>
<div class="sar">
  <?php mesaj_goster() ?>
  <div class="liste-bas"><h1>Araçlar</h1><a class="dugme" href="arac-form.php">Yeni araç ekle</a></div>
  <div class="tablo"><table>
    <thead><tr><th>Araç</th><th>Plaka</th><th>Sınıf</th><th class="sag">Günlük fiyat</th><th>Yayın</th><th>İşlem</th></tr></thead>
    <tbody>
    <?php foreach ($araclar as $a): ?>
      <tr>
        <td><div class="arac-hucre"><?= arac_resmi($a, '../') ?><span><b><?= e($a['marka'] . ' ' . $a['model']) ?></b><br><small><?= e($a['yil'] . ', ' . $a['vites'] . ', ' . $a['yakit']) ?></small></span></div></td>
        <td><?= plaka($a['plaka']) ?></td>
        <td><?= e($a['kategori']) ?></td>
        <td class="sag"><b><?= para($a['gunluk_fiyat']) ?></b></td>
        <td><span class="durum <?= $a['aktif'] ? 'onaylandi' : 'iptal' ?>"><?= $a['aktif'] ? 'Yayında' : 'Yayında değil' ?></span></td>
        <td><form method="post" class="yan-yana"><?= csrf_alani() ?><input type="hidden" name="id" value="<?= e($a['id']) ?>">
          <a class="dugme kucuk" href="arac-form.php?id=<?= e($a['id']) ?>">Düzenle</a>
          <button class="dugme kucuk ikinci" name="islem" value="durum"><?= $a['aktif'] ? 'Yayından kaldır' : 'Yayına al' ?></button>
          <button class="dugme kucuk ikinci" name="islem" value="sil" data-onay="<?= e($a['marka'] . ' ' . $a['model']) ?> silinsin mi? Bu işlem geri alınamaz.">Sil</button>
        </form></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table></div>
</div>
<?php require '../inc/alt.php';
