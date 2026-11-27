<?php
declare(strict_types=1);
namespace App\Core;
final class DeviceDetector
{
 public static function isMobile(?string $agent=null):bool{return preg_match('/android|iphone|ipod|mobile|windows phone/i',$agent??($_SERVER['HTTP_USER_AGENT']??''))===1;}
 public static function isBot(?string $agent=null):bool{return preg_match('/bot|crawler|spider|slurp|preview/i',$agent??($_SERVER['HTTP_USER_AGENT']??''))===1;}
 public static function isTablet(?string $agent=null):bool{$agent=$agent??($_SERVER['HTTP_USER_AGENT']??'');return preg_match('/ipad|tablet/i',$agent)===1;}
}
