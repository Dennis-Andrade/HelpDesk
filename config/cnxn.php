<?php
declare(strict_types=1);

namespace Config;

final class Cnxn
{
        private static $pdo = null;

    public static function pdo(): \PDO
    {
        if (self::$pdo instanceof \PDO) {
            return self::$pdo;
        }

        $host = getenv('PGHOST')     ?: '127.0.0.1';
        $port = getenv('PGPORT')     ?: '5434';
        $db   = getenv('PGDATABASE') ?: 'helpdesk';
        $user = getenv('PGUSER')     ?: 'postgres';
        $pass = getenv('PGPASSWORD') ?: '';

        $dsn  = "pgsql:host={$host};port={$port};dbname={$db}";

        $pdo = new \PDO($dsn, $user, $pass, [
            \PDO::ATTR_ERRMODE            => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES   => false,
            \PDO::ATTR_CASE               => \PDO::CASE_NATURAL,
        ]);
        $tz      = getenv('APP_TZ')   ?: 'UTC';
        $appName = getenv('APP_NAME') ?: 'helpdesk-php7';
        $pdo->exec("SET application_name TO " . $pdo->quote($appName));
        $pdo->exec("SET TIME ZONE " . $pdo->quote($tz));
        $pdo->exec("SET search_path TO public");
        $pdo->exec("SET client_encoding TO 'UTF8'");

        self::$pdo = $pdo;
        return self::$pdo;
    }
}

function db(): \PDO
{
    return Cnxn::pdo();
}

function pg()
{
    static $pg = null;
    if ($pg !== null) {
        return $pg;
    }

    $host = getenv('PGHOST')     ?: '127.0.0.1';
    $port = getenv('PGPORT')     ?: '5433';
    $db   = getenv('PGDATABASE') ?: 'helpdesk';
    $user = getenv('PGUSER')     ?: 'postgres';
    $pass = getenv('PGPASSWORD') ?: '';

    $connStr = sprintf('host=%s port=%s dbname=%s user=%s password=%s', $host, $port, $db, $user, $pass);
    $pg = \pg_connect($connStr);
    if (!$pg) {
        throw new \RuntimeException('No se pudo conectar con pg_*');
    }

    return $pg;
}
