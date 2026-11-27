<?php
declare(strict_types=1);
namespace App\Core;
use PDO;
use PDOException;
final class Database
{
    private static ?PDO $connection=null;
    public static function connection(): PDO
    {
        if (self::$connection) return self::$connection;
        $c=require BASE_PATH.'/config/database.php'; $dsn=sprintf('pgsql:host=%s;port=%s;dbname=%s;sslmode=%s',$c['host'],$c['port'],$c['database'],$c['sslmode']??'prefer');
        try { self::$connection=new PDO($dsn,$c['username'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]); }
        catch(PDOException $e) { throw new PDOException('Tidak dapat terhubung ke database PostgreSQL.',(int)$e->getCode(),$e); }
        return self::$connection;
    }
    public static function disconnect(): void { self::$connection=null; }
}
