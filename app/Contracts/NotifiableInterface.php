<?php
declare(strict_types=1);
namespace App\Contracts;
interface NotifiableInterface{public function notify(string $tab,string $title,string $message='',?string $url=null):void;}
