<?php
require 'inc/fonksiyonlar.php';

$alis = girdi($_GET, 'alis');
$iade = girdi($_GET, 'iade');
$kategori = girdi($_GET, 'kategori');
$sirala = girdi($_GET, 'sirala');

$tarihVar = $alis !== '' || $iade !== '';
$hata = $tarihVar ? tarih_hatasi($alis, $iade) : null;
$gun = $tarihVar && !$hata ? gun_sayisi($alis, $iade) : 0;

$sql = 'SELECT * FROM araclar a WHERE aktif = 1';
$deger = [];
if (in_array($kategori, KATEGORILER, true)) {
    $sql .= ' AND kategori = ?';
    $deger[] = $kategori;
}
if ($gun) {
    $sql .= " AND NOT EXISTS (SELECT 1 FROM rezervasyonlar r WHERE r.arac_id = a.id
              AND r.durum IN ('beklemede','onaylandi') AND r.alis_tarihi < ? AND r.iade_tarihi > ?)";
    array_push($deger, $iade, $alis);
}
$sql .= $sirala === 'azalan' ? ' ORDER BY gunluk_fiyat DESC' : ' ORDER BY gunluk_fiyat ASC';
$araclar = sorgu($sql, $deger)->fetchAll();

$baglanti = function (array $degisen) use ($alis, $iade, $kategori, $sirala) {
    $p = array_filter(array_merge(compact('alis', 'iade', 'kategori', 'sirala'), $degisen));
    return 'index.php' . ($p ? '?' . http_build_query($p) : '') . '#araclar';
};

$baslik = 'Günlük araç kiralama';
require 'inc/ust.php';
?>
<section class="giris">
  <div class="sar">
    <h1>Tarihini seç, günlük fiyatını gör, yola çık.</h1>
    <form class="arama" method="get" action="index.php#araclar" data-tarihler>
      <label>Alış tarihi <input type="date" name="alis" required min="<?= date('Y-m-d') ?>" value="<?= e($alis) ?>"></label>
      <label>İade tarihi <input type="date" name="iade" required min="<?= date('Y-m-d', strtotime('+1 day')) ?>" value="<?= e($iade) ?>"></label>
      <?php if ($kategori): ?><input type="hidden" name="kategori" value="<?= e($kategori) ?>"><?php endif ?>
      <button class="dugme">Müsait araçları göster</button>
    </form>
  </div>
  <div class="yol" aria-hidden="true"><img src="resimler/renault-clio.svg" alt=""></div>
</section>

<section class="sar liste" id="araclar">
  <?php mesaj_goster() ?>
  <?php if ($hata): ?><div class="mesaj hata" role="alert"><?= e($hata) ?></div><?php endif ?>
  <div class="liste-bas">
    <h2><?= $gun ? count($araclar) . ' müsait araç' : 'Araçlarımız' ?></h2>
    <?php if ($gun): ?>
      <p><?= tarih($alis, false) ?> – <?= tarih($iade) ?>, <?= $gun ?> gün. <a href="<?= e($baglanti(['alis' => '', 'iade' => ''])) ?>">Tarihi temizle</a></p>
    <?php endif ?>
  </div>
  <div class="suzgec">
    <nav aria-label="Araç sınıfı">
      <a href="<?= e($baglanti(['kategori' => ''])) ?>"<?= $kategori === '' ? ' aria-current="true"' : '' ?>>Tümü</a>
      <?php foreach (KATEGORILER as $k): ?>
        <a href="<?= e($baglanti(['kategori' => $k])) ?>"<?= $kategori === $k ? ' aria-current="true"' : '' ?>><?= e($k) ?></a>
      <?php endforeach ?>
    </nav>
    <a class="sira" href="<?= e($baglanti(['sirala' => $sirala === 'azalan' ? '' : 'azalan'])) ?>">
      <?= $sirala === 'azalan' ? 'Önce ucuz olanı göster' : 'Önce pahalı olanı göster' ?></a>
  </div>

  <?php if (!$araclar): ?>
    <p class="bos">Bu seçimle müsait araç yok. Başka bir sınıf ya da tarih deneyin.</p>
  <?php endif ?>

  <div class="izgara">
  <?php foreach ($araclar as $a):
      $adres = 'arac.php?' . http_build_query(['id' => $a['id']] + ($gun ? ['alis' => $alis, 'iade' => $iade] : [])); ?>
    <article class="kart">
      <div class="resim"><?= arac_resmi($a) ?></div>
      <div class="ic">
        <?= plaka($a['plaka']) ?>
        <h3><a href="<?= e($adres) ?>"><?= e($a['marka'] . ' ' . $a['model']) ?></a></h3>
        <p class="ozellik"><?= e($a['yil']) ?> model, <?= e(mb_strtolower($a['vites'])) ?>, <?= e(mb_strtolower($a['yakit'])) ?>, <?= e($a['koltuk']) ?> kişilik</p>
        <div class="fiyat">
          <p><strong><?= para($a['gunluk_fiyat']) ?></strong> / gün
          <?php if ($gun): ?><br><span><?= $gun ?> gün toplam <?= para($a['gunluk_fiyat'] * $gun) ?></span><?php endif ?></p>
          <span class="dugme kucuk" aria-hidden="true">İncele</span>
        </div>
      </div>
    </article>
  <?php endforeach ?>
  </div>
</section>
<?php require 'inc/alt.php';
