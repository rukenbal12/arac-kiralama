-- Araç kiralama veritabanı.
-- Site ilk açıldığında bu dosyayı kendisi yükler; elle içe aktarmanız gerekmez.

CREATE TABLE IF NOT EXISTS araclar (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  marka VARCHAR(50) NOT NULL,
  model VARCHAR(80) NOT NULL,
  yil SMALLINT UNSIGNED NOT NULL,
  plaka VARCHAR(15) NOT NULL UNIQUE,
  kategori VARCHAR(30) NOT NULL,
  vites VARCHAR(20) NOT NULL,
  yakit VARCHAR(20) NOT NULL,
  koltuk TINYINT UNSIGNED NOT NULL,
  bagaj SMALLINT UNSIGNED NOT NULL COMMENT 'litre',
  gunluk_fiyat DECIMAL(10,2) NOT NULL,
  aciklama TEXT NOT NULL,
  resim VARCHAR(120) NOT NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

CREATE TABLE IF NOT EXISTS rezervasyonlar (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kod CHAR(8) NOT NULL UNIQUE,
  arac_id INT UNSIGNED NOT NULL,
  ad_soyad VARCHAR(100) NOT NULL,
  telefon CHAR(10) NOT NULL,
  eposta VARCHAR(120) NOT NULL,
  teslim_yeri VARCHAR(80) NOT NULL,
  alis_tarihi DATE NOT NULL,
  iade_tarihi DATE NOT NULL,
  gun SMALLINT UNSIGNED NOT NULL,
  gunluk_fiyat DECIMAL(10,2) NOT NULL COMMENT 'rezervasyon anındaki fiyat',
  toplam DECIMAL(12,2) NOT NULL,
  notlar VARCHAR(500) NOT NULL DEFAULT '',
  durum ENUM('beklemede','onaylandi','tamamlandi','iptal') NOT NULL DEFAULT 'beklemede',
  olusturma DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (arac_id, alis_tarihi, iade_tarihi),
  FOREIGN KEY (arac_id) REFERENCES araclar(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

INSERT IGNORE INTO araclar (marka, model, yil, plaka, kategori, vites, yakit, koltuk, bagaj, gunluk_fiyat, aciklama, resim) VALUES
('Fiat', 'Egea', 2023, '34 ORN 101', 'Ekonomik', 'Manuel', 'Dizel', 5, 520, 1450, 'Geniş bagajlı, az yakan aile sedanı. Uzun yol için hesaplı bir seçim.', 'fiat-egea.svg'),
('Renault', 'Clio', 2024, '34 ORN 102', 'Ekonomik', 'Otomatik', 'Benzin', 5, 390, 1600, 'Şehir içinde kolay park edilen otomatik hatchback.', 'renault-clio.svg'),
('Hyundai', 'i20', 2024, '34 ORN 103', 'Ekonomik', 'Otomatik', 'Benzin', 5, 350, 1550, 'Kompakt ölçüler, rahat iç mekân. Günlük kullanıma uygun.', 'hyundai-i20.svg'),
('Toyota', 'Corolla', 2024, '34 ORN 104', 'Orta sınıf', 'Otomatik', 'Hibrit', 5, 470, 2200, 'Hibrit motoruyla şehir içinde sessiz ve tutumlu.', 'toyota-corolla.svg'),
('Dacia', 'Duster', 2024, '34 ORN 105', 'SUV', 'Manuel', 'Dizel', 5, 470, 2350, 'Yüksek yapısıyla köy yolu ve dağ rotalarında rahat eder.', 'dacia-duster.svg'),
('Nissan', 'Qashqai', 2024, '34 ORN 106', 'SUV', 'Otomatik', 'Hibrit', 5, 500, 2900, 'Yüksek sürüş konumu, geniş bagaj ve otomatik vites.', 'nissan-qashqai.svg'),
('Volkswagen', 'Passat', 2022, '34 ORN 107', 'Üst sınıf', 'Otomatik', 'Dizel', 5, 580, 3300, 'İş seyahatleri ve uzun yol için konforlu büyük sedan.', 'volkswagen-passat.svg'),
('Togg', 'T10X', 2024, '34 ORN 108', 'SUV', 'Otomatik', 'Elektrik', 5, 440, 3600, 'Tamamen elektrikli SUV. Araç şarj edilmiş olarak teslim edilir.', 'togg-t10x.svg'),
('Ford', 'Tourneo Custom', 2023, '34 ORN 109', 'Minibüs', 'Manuel', 'Dizel', 9, 900, 4200, 'Sürücü dahil 9 kişilik. Kalabalık aile ve gruplar için.', 'ford-tourneo-custom.svg');

CREATE TABLE IF NOT EXISTS yoneticiler (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kullanici_adi VARCHAR(50) NOT NULL UNIQUE,
  sifre_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;

-- Kullanıcı adı: admin  Şifre: admin123 (ilk girişte değiştirin)
INSERT IGNORE INTO yoneticiler (kullanici_adi, sifre_hash) VALUES
('admin', '$2y$10$TJKGqev9W01RKWarpdu4oentTljxt38EWFK/JbzqkpQ0/XDQP4T06');
