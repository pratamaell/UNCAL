<?php
declare(strict_types=1);
namespace App\Services;
use App\Contracts\MailerInterface;
use App\Mail\LogMailer;
use App\Mail\SmtpMailer;
final class MailerFactory{public static function make():MailerInterface{$c=require BASE_PATH.'/config/mail.php';return($c['driver']??'log')==='smtp'?new SmtpMailer():new LogMailer();}}
