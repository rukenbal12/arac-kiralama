// Alış/iade tarihlerini birbirine bağlar ve toplam tutarı anlık gösterir.
document.querySelectorAll('[data-tarihler]').forEach(form => {
  const alis = form.elements.alis, iade = form.elements.iade;
  const kutu = form.querySelector('[data-toplam]');
  const para = new Intl.NumberFormat('tr-TR', { maximumFractionDigits: 2 });

  function guncelle() {
    if (alis.value) {
      const ertesi = new Date(alis.value + 'T00:00:00Z');
      ertesi.setUTCDate(ertesi.getUTCDate() + 1);
      iade.min = ertesi.toISOString().slice(0, 10);
      if (iade.value && iade.value < iade.min) iade.value = iade.min;
    }
    if (!kutu) return;
    const gun = alis.value && iade.value ? Math.round((Date.parse(iade.value) - Date.parse(alis.value)) / 864e5) : 0;
    kutu.textContent = gun > 0
      ? `${gun} gün toplam: ${para.format(gun * form.dataset.fiyat)} ₺`
      : 'Toplam tutar için tarih seçin.';
    kutu.classList.toggle('dolu-tutar', gun > 0);
  }
  alis.addEventListener('change', guncelle);
  iade.addEventListener('change', guncelle);
  guncelle();
});

// Geri alınamayan işlemlerden önce sorar.
document.addEventListener('click', olay => {
  const d = olay.target.closest('[data-onay]');
  if (d && !confirm(d.dataset.onay)) olay.preventDefault();
});
