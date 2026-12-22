<?php
// ---- Veritabanı (XAMPP varsayılanları) ----
const DB_SUNUCU    = 'localhost';
const DB_ADI       = 'arac_kiralama';
const DB_KULLANICI = 'root';
const DB_SIFRE     = '';

// ---- Firma bilgileri: kendi bilgilerinizle değiştirin ----
const FIRMA_ADI     = 'Anayol Araç Kiralama';
const FIRMA_TELEFON = '0412 000 00 00';
const FIRMA_EPOSTA  = 'bilgi@ornek.com';
const FIRMA_ADRES   = 'Örnek Mah. Örnek Cad. No: 1, Diyarbakır';

// Müşterinin aracı teslim alabileceği yerler
const TESLIM_YERLERI = ['Merkez Ofis', 'Havalimanı', 'Otogar'];

// Bir rezervasyon en fazla kaç gün olabilir
const EN_FAZLA_GUN = 60;

date_default_timezone_set('Europe/Istanbul');
