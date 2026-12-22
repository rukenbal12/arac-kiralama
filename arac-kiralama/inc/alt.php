</main>
<?php if (empty($yonetim)): ?>
<footer class="alt">
  <div class="sar">
    <p><b><?= e(FIRMA_ADI) ?></b><br><?= e(FIRMA_ADRES) ?></p>
    <p><?= e(FIRMA_TELEFON) ?><br><?= e(FIRMA_EPOSTA) ?></p>
    <p><a href="admin/index.php">Yönetici girişi</a></p>
  </div>
</footer>
<?php endif ?>
</body>
</html>
