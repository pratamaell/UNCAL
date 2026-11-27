<?php
declare(strict_types=1);
namespace App\Core;

final class Auth
{
    public static function id():?int{$id=Session::get('user_id');return $id===null?null:(int)$id;}
    public static function role():?string{return Session::get('role');}
    public static function check():bool{return self::id()!==null;}
    public static function login(array $user):void{Session::regenerate();Session::put('user_id',(int)$user['id_user']);Session::put('role',(string)$user['role']);Session::put('nama',(string)$user['nama']);}
    public static function logout():void{Session::forget('user_id');Session::forget('role');Session::forget('nama');Session::regenerate();}
}
