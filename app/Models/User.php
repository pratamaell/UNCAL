<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Model;use App\Contracts\NotifiableInterface;
abstract class User extends Model implements NotifiableInterface
{
    public function findByEmail(string $email):?array{$q=$this->db->prepare('SELECT * FROM users WHERE lower(email)=lower(:email) LIMIT 1');$q->execute(['email'=>$email]);return $q->fetch()?:null;}
    public function find(int $id):?array{$q=$this->db->prepare('SELECT id_user,nama,email,role,email_verified_at FROM users WHERE id_user=:id');$q->execute(['id'=>$id]);return $q->fetch()?:null;}
    public function notify(string $tab,string $title,string $message='',?string $url=null):void{$q=$this->db->prepare('INSERT INTO notifikasi(user_id,tipe_tab,judul,isi,tautan) VALUES(:user,:tab,:title,:body,:url)');$q->execute(['user'=>$this->id(), 'tab'=>$tab,'title'=>$title,'body'=>$message,'url'=>$url]);}
    private function id():int{return (int)($_SESSION['user_id']??0);}
}
