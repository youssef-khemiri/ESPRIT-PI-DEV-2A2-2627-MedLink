<?php
class Database { private static $pdo; public static function get(){ if(!self::$pdo) self::$pdo=new PDO('mysql:host='.ASSISTANCE_DB_HOST.';dbname='.ASSISTANCE_DB_NAME.';charset=utf8mb4',ASSISTANCE_DB_USER,ASSISTANCE_DB_PASS,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]); return self::$pdo; } }
