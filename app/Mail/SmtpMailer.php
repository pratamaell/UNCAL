<?php
declare(strict_types=1);
namespace App\Mail;
use App\Contracts\MailerInterface;
final class SmtpMailer implements MailerInterface
{
 public function send(string $to,string $subject,string $html):bool
 {
  $c=require BASE_PATH.'/config/mail.php';$host=$c['host'];if($host==='')return false;$port=(int)$c['port'];$encryption=$c['encryption']??'tls';$socket=stream_socket_client(($encryption==='ssl'?'ssl://':'tcp://').$host.':'.$port,$errno,$errstr,15,STREAM_CLIENT_CONNECT,stream_context_create(['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true]]));if(!$socket)return false;stream_set_timeout($socket,15);
  try{$this->expect($socket,[220]);$this->command($socket,'EHLO uncal.local',[250]);if($encryption==='tls'){$this->command($socket,'STARTTLS',[220]);if(!stream_socket_enable_crypto($socket,true,STREAM_CRYPTO_METHOD_TLS_CLIENT))throw new \RuntimeException('TLS gagal.');$this->command($socket,'EHLO uncal.local',[250]);}if($c['username']!==''){$this->command($socket,'AUTH LOGIN',[334]);$this->command($socket,base64_encode($c['username']),[334]);$this->command($socket,base64_encode($c['password']),[235]);}
   $from=$c['from_address'];$this->command($socket,'MAIL FROM:<'.$from.'>',[250]);$this->command($socket,'RCPT TO:<'.$to.'>',[250,251]);$this->command($socket,'DATA',[354]);$headers=['From: '.$c['from_name'].' <'.$from.'>','To: '.$to,'Subject: =?UTF-8?B?'.base64_encode($subject).'?=','MIME-Version: 1.0','Content-Type: text/html; charset=UTF-8','Content-Transfer-Encoding: 8bit'];$body=implode("\r\n",$headers)."\r\n\r\n".preg_replace('/(?m)^\./','..',$html)."\r\n.";$this->write($socket,$body);$this->expect($socket,[250]);$this->command($socket,'QUIT',[221]);return true;
  }catch(\Throwable $e){error_log('SMTP: '.$e->getMessage());return false;}finally{fclose($socket);}
 }
 private function command($socket,string $command,array $codes):void{$this->write($socket,$command);$this->expect($socket,$codes);}
 private function write($socket,string $value):void{if(fwrite($socket,$value."\r\n")===false)throw new \RuntimeException('Gagal menulis ke server email.');}
 private function expect($socket,array $codes):void{$response='';do{$line=fgets($socket,515);if($line===false)throw new \RuntimeException('Respons server email terputus.');$response.=$line;}while(isset($line[3])&&$line[3]==='-');$code=(int)substr($response,0,3);if(!in_array($code,$codes,true))throw new \RuntimeException('Respons SMTP: '.trim($response));}
}
