<?php
require_once __DIR__ . '/db.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_name('arackiralama');
session_start();

const DURUMLAR = [
    'beklemede'  => 'Onay bekliyor',
    'onaylandi'  => 'Onaylandı',
    'tamamlandi' => 'Tamamlandı',
    'iptal'      => 'İptal edildi',
];
const KATEGORILER = ['Ekonomik', 'Orta sınıf', 'SUV', 'Üst sınıf', 'Minibüs'];
const VITESLER    = ['Manuel', 'Otomatik'];
const YAKITLAR    = ['Benzin', 'Dizel', 'Hibrit', 'Elektrik', 'LPG'];

/** Ekrana güvenli yazdırma (XSS koruması). */
function e($metin): string
{
    return htmlspecialchars((string) $metin, ENT_QUOTES, 'UTF-8');
}

function para($tutar): string
{
    $kurus = fmod((float) $tutar, 1.0) != 0.0 ? 2 : 0;
    return number_format((float) $tutar, $kurus, ',', '.') . ' ₺';
}

/** 2026-12-25 -> 25 Aralık 2026 */
function tarih(string $t, bool $yil = true): string
{
    $aylar = ['', 'Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    [$y, $a, $g] = array_map('intval', explode('-', substr($t, 0, 10)));
    return $g . ' ' . $aylar[$a] . ($yil ? ' ' . $y : '');
}

function yonlendir(string $adres): void
{
    header('Location: ' . $adres);
    exit;
}

// ---- Tek seferlik mesajlar ----
function mesaj(string $tur, string $metin): void
{
    $_SESSION['mesaj'] = [$tur, $metin];
}

function mesaj_goster(): void
{
    if (!empty($_SESSION['mesaj'])) {
        [$tur, $metin] = $_SESSION['mesaj'];
        unset($_SESSION['mesaj']);
        echo '<div class="mesaj ' . e($tur) . '" role="status">' . e($metin) . '</div>';
    }
}

// ---- Form güvenliği (CSRF) ----
function csrf_alani(): string
{
    $_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function csrf_kontrol(): void
{
    $gelen = $_POST['csrf'] ?? '';
    if (!is_string($gelen) || !hash_equals($_SESSION['csrf'] ?? '-', $gelen)) {
        http_response_code(400);
        exit('Formun süresi dolmuş. Geri dönüp sayfayı yenileyin ve tekrar deneyin.');
    }
}

/** Formdan/adresten metin okur; dizi gönderilirse boş sayar. */
function girdi(array $kaynak, string $ad): string
{
    $d = $kaynak[$ad] ?? '';
    return is_string($d) ? trim($d) : '';
}

// ---- Tarih ve müsaitlik ----
function gun_sayisi(string $alis, string $iade): int
{
    return (int) (new DateTime($alis))->diff(new DateTime($iade))->format('%r%a');
}

function tarih_gecerli(string $t): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $t);
    return $d && $d->format('Y-m-d') === $t;
}

/** Tarih aralığında sorun varsa açıklamasını, yoksa null döndürür. */
function tarih_hatasi(string $alis, string $iade): ?string
{
    if (!tarih_gecerli($alis) || !tarih_gecerli($iade)) {
        return 'Alış ve iade tarihini seçin.';
    }
    if ($alis < date('Y-m-d')) {
        return 'Alış tarihi bugünden önce olamaz.';
    }
    if ($iade <= $alis) {
        return 'İade tarihi, alış tarihinden en az bir gün sonra olmalı.';
    }
    if (gun_sayisi($alis, $iade) > EN_FAZLA_GUN) {
        return 'En fazla ' . EN_FAZLA_GUN . ' günlük rezervasyon yapılabilir.';
    }
    return null;
}

/**
 * İki aralık, biri diğeri bitmeden başlıyorsa çakışır.
 * İade günü aynı araç başka bir müşteriye teslim edilebilir.
 */
function arac_musait(int $aracId, string $alis, string $iade): bool
{
    return !sorgu(
        "SELECT id FROM rezervasyonlar
         WHERE arac_id = ? AND durum IN ('beklemede','onaylandi')
           AND alis_tarihi < ? AND iade_tarihi > ? LIMIT 1",
        [$aracId, $iade, $alis]
    )->fetch();
}

/** 0532..., +90 532... gibi yazımları 10 haneye indirir; geçersizse null. */
function telefon_duzelt(string $t): ?string
{
    $r = preg_replace('/\D/', '', $t);
    $r = preg_replace('/^(0090|90|0)(?=\d{10}$)/', '', $r);
    return preg_match('/^[2-5]\d{9}$/', $r) ? $r : null;
}

function telefon_yaz(string $t): string
{
    return preg_replace('/^(\d{3})(\d{3})(\d{2})(\d{2})$/', '0$1 $2 $3 $4', $t);
}

/** Yöneticinin yüklediği fotoğraf çerçeveyi doldurur, çizimler içine sığar. */
function arac_resmi(array $arac, string $kok = ''): string
{
    $foto = strpos($arac['resim'], 'yuklenen/') === 0;
    return '<img class="' . ($foto ? 'foto' : 'cizim') . '" src="' . $kok . 'resimler/' . e($arac['resim'])
        . '" alt="' . e($arac['marka'] . ' ' . $arac['model']) . '">';
}

function plaka(string $p): string
{
    return '<span class="plaka"><i>TR</i><b>' . e($p) . '</b></span>';
}

// ---- Yönetici ----
function yonetici_gerekli(): void
{
    if (empty($_SESSION['yonetici_id'])) {
        yonlendir('giris.php');
    }
}
