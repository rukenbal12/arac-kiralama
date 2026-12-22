# Araç Kiralama ve Rezervasyon Sistemi

PHP 8 ve MySQL ile yazıldı. Ek kütüphane gerekmez.

## Kurulum (MacBook, XAMPP)

1. `arac-kiralama` klasörünü `/Applications/XAMPP/htdocs/` içine kopyalayın.
   (Windows'ta: `C:\xampp\htdocs\`)
2. XAMPP'ta **Apache Web Server** ve **MySQL Database**'i başlatın.
3. Tarayıcıda `http://localhost/arac-kiralama/` adresini açın.

Veritabanı, tablolar ve 9 örnek araç ilk açılışta kendiliğinden kurulur.

## Yönetim paneli

- Adres: `http://localhost/arac-kiralama/admin/`
- Kullanıcı adı: `admin`
- Şifre: `admin123` (ilk girişte "Şifre" sayfasından değiştirin)

## Fotoğraf yüklenmiyorsa (Mac)

Terminal'de şu komutu çalıştırın:

    chmod 777 /Applications/XAMPP/htdocs/arac-kiralama/resimler/yuklenen

## Neyi nereden değiştiririm?

| İstediğiniz | Yer |
|---|---|
| Firma adı, telefon, adres, teslim yerleri | `inc/config.php` |
| Veritabanı kullanıcı adı ve şifresi | `inc/config.php` |
| Araçlar, fiyatlar, fotoğraflar | Yönetim paneli > Araçlar |
| Renkler ve görünüm | `assets/stil.css` (en üstteki `:root`) |

## Dosyalar

    index.php           Araç listesi, tarih arama, sınıf ve fiyat sıralaması
    arac.php            Araç detayı ve rezervasyon formu
    rezervasyonum.php   Kod ve telefonla sorgulama, iptal
    admin/              Giriş, rezervasyonlar, araç ekleme/düzenleme, şifre
    inc/                Ayarlar, veritabanı bağlantısı, ortak fonksiyonlar
    resimler/           Örnek çizimler; yüklenen fotoğraflar "yuklenen" içinde
    database.sql        Tablolar ve örnek veriler

## Tablolar

- `araclar`: araç bilgileri ve günlük fiyat
- `rezervasyonlar`: müşteri, tarihler, gün sayısı, toplam ve durum (`arac_id` ile `araclar`a bağlı)
- `yoneticiler`: panel kullanıcıları (şifreler hash'li)

## Kurallar

- Toplam = günlük fiyat × gün sayısı. Fiyat her zaman sunucuda hesaplanır.
- Aynı araç çakışan tarihlere ikinci kez verilmez. İade günü yeni müşteriye verilebilir.
- "Onay bekliyor" ve "Onaylandı" durumları aracı dolu gösterir; iptal edilince günler açılır.
