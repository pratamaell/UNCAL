<?php
declare(strict_types=1);
namespace App\Core;
final class Session
{
    public static function get(string $key,mixed $default=null):mixed{return $_SESSION[$key]??$default;}
    public static function put(string $key,mixed $value):void{$_SESSION[$key]=$value;}
    public static function forget(string $key):void{unset($_SESSION[$key]);}
    public static function regenerate():void{if(session_status()===PHP_SESSION_ACTIVE)session_regenerate_id(true);}
    public static function flash(string $key,mixed $value):void{$_SESSION['_flash'][$key]=$value;}
    public static function pullFlash(string $key,mixed $default=null):mixed{$v=$_SESSION['_flash'][$key]??$default;unset($_SESSION['_flash'][$key]);return $v;}
    public static function destroy():void{$_SESSION=[];if(ini_get('session.use_cookies')){$p=session_get_cookie_params();setcookie(session_name(),' ',time()-42000,$p['path'],$p['domain'],$p['secure'],$p['httponly']);}session_destroy();}
}
