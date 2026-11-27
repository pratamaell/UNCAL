<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\Database;
final class TokenService
{
 public function issue(int $user,string $purpose,int $minutes=60):string{$raw=bin2hex(random_bytes(32));$q=Database::connection()->prepare("INSERT INTO token_email(user_id,token_hash,tujuan,expires_at) VALUES(:u,:h,:purpose,now()+(:mins||' minutes')::interval)");$q->execute(['u'=>$user,'h'=>hash('sha256',$raw),'purpose'=>$purpose,'mins'=>$minutes]);return$raw;}
 public function consume(string $token,string $purpose):?int{$db=Database::connection();$q=$db->prepare('UPDATE token_email SET used_at=now() WHERE token_hash=:hash AND tujuan=:purpose AND used_at IS NULL AND expires_at>now() RETURNING user_id');$q->execute(['hash'=>hash('sha256',$token),'purpose'=>$purpose]);$id=$q->fetchColumn();return$id===false?null:(int)$id;}
}
