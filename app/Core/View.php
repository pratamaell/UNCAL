<?php
declare(strict_types=1);
namespace App\Core;
use RuntimeException;
final class View
{
    public static function render(string $name,array $data=[]):string
    {
        $relative=str_replace(['..','\\'],['','/'],$name);$path=BASE_PATH.'/views/'.$relative.'.php';
        if(!is_file($path))throw new RuntimeException('View tidak ditemukan: '.$name);
        extract($data,EXTR_SKIP);ob_start();try{require $path;return(string)ob_get_clean();}catch(\Throwable $e){ob_end_clean();throw $e;}
    }
    public static function escape(mixed $value):string{return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
    public static function toBool(mixed $value):bool{return in_array($value,[true,1,'1','t','true'],true);}
}
