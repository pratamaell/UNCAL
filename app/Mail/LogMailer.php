<?php
declare(strict_types=1);
namespace App\Mail;
use App\Contracts\MailerInterface;
final class LogMailer implements MailerInterface
{
 public function send(string $to,string $subject,string $html):bool{$dir=BASE_PATH.'/storage/logs';if(!is_dir($dir))mkdir($dir,0750,true);$text=preg_replace_callback('/<a\s+[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)<\/a>/is',static fn(array $m):string=>strip_tags($m[2]).' ('.$m[1].')',$html)??$html;$text=html_entity_decode(strip_tags($text),ENT_QUOTES|ENT_HTML5,'UTF-8');$entry=sprintf("[%s] TO: %s | SUBJECT: %s\n%s\n\n",date(DATE_ATOM),$to,str_replace(["\r","\n"],' ',$subject),trim($text));return file_put_contents($dir.'/mail.log',$entry,FILE_APPEND|LOCK_EX)!==false;}
}
