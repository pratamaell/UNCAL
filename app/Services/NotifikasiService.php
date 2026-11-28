<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\Database;
final class NotifikasiService
{
 public function forUser(int $user,string $tab=''):array{$sql='SELECT * FROM notifikasi WHERE user_id=:user';$p=['user'=>$user];if(in_array($tab,['klaim','ulasan','event'],true)){$sql.=' AND tipe_tab=:tab';$p['tab']=$tab;}$q=Database::connection()->prepare($sql.' ORDER BY created_at DESC LIMIT 100');$q->execute($p);return$q->fetchAll();}
 public function unreadCount(int $user):int{$q=Database::connection()->prepare('SELECT count(*) FROM notifikasi WHERE user_id=:user AND dibaca_at IS NULL');$q->execute(['user'=>$user]);return(int)$q->fetchColumn();}
 public function markRead(int $user,int $notification):void{$q=Database::connection()->prepare('UPDATE notifikasi SET dibaca_at=now() WHERE id_notifikasi=:id AND user_id=:user');$q->execute(['id'=>$notification,'user'=>$user]);}
 public function send(int $user,string $tab,string $title,string $message='',?string $url=null):void{if(!in_array($tab,['klaim','ulasan','event'],true))throw new \InvalidArgumentException('Tab notifikasi tidak valid.');$q=Database::connection()->prepare('INSERT INTO notifikasi(user_id,tipe_tab,judul,isi,tautan) VALUES(:user,:tab,:title,:body,:url)');$q->execute(['user'=>$user,'tab'=>$tab,'title'=>$title,'body'=>$message,'url'=>$url]);}
 public function sendToRole(string $role,string $tab,string $title,string $message=''):void{if(!in_array($role,['wisatawan','pengelola','admin'],true))return;$q=Database::connection()->prepare("INSERT INTO notifikasi(user_id,tipe_tab,judul,isi) SELECT id_user,:tab,:title,:body FROM users WHERE role=:role AND status='aktif'");$q->execute(['tab'=>$tab,'title'=>$title,'body'=>$message,'role'=>$role]);}
}
