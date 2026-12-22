<?php
require_once __DIR__ . '/config.php';

/** Veritabanı bağlantısı. İlk açılışta veritabanını ve tabloları kendisi kurar. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }

    $ayar = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $dsn = 'mysql:host=' . DB_SUNUCU . ';charset=utf8mb4';

    try {
        try {
            $baglanti = new PDO($dsn . ';dbname=' . DB_ADI, DB_KULLANICI, DB_SIFRE, $ayar);
        } catch (PDOException $e) {
            if ((int) $e->getCode() !== 1049) { // 1049: veritabanı yok
                throw $e;
            }
            $baglanti = new PDO($dsn, DB_KULLANICI, DB_SIFRE, $ayar);
            $baglanti->exec('CREATE DATABASE IF NOT EXISTS `' . DB_ADI . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci');
            $baglanti->exec('USE `' . DB_ADI . '`');
        }

        // "yoneticiler" en son oluşturulan tablodur; yoksa kurulum yapılmamış demektir.
        if (!$baglanti->query("SHOW TABLES LIKE 'yoneticiler'")->fetch()) {
            $sql = file_get_contents(__DIR__ . '/../database.sql');
            foreach (preg_split('/;\s*\n/', $sql) as $komut) {
                if (trim($komut) !== '') {
                    $baglanti->exec($komut);
                }
            }
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(500);
        exit('<!doctype html><html lang="tr"><meta charset="utf-8"><title>Veritabanına bağlanılamadı</title>'
            . '<body style="font:17px/1.6 sans-serif;max-width:560px;margin:80px auto;padding:0 20px">'
            . '<h1>Veritabanına bağlanılamadı</h1><p>XAMPP içinde <b>MySQL Database</b> çalışıyor mu? '
            . 'Çalışıyorsa <code>inc/config.php</code> içindeki kullanıcı adı ve şifreyi kontrol edin.</p>');
    }

    return $pdo = $baglanti;
}

/** Hazırlanmış sorgu çalıştırır. */
function sorgu(string $sql, array $degerler = []): PDOStatement
{
    $s = db()->prepare($sql);
    $s->execute($degerler);
    return $s;
}
