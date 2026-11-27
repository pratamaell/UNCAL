<?php
declare(strict_types=1);
namespace App\Services;

use PDO;

final class AdminAuditService
{
    public function record(PDO $db,int $userId,string $action,string $targetType,int $targetId,string $targetName,string $decision,?string $reason):void
    {
        $admin=$db->prepare('INSERT INTO admin(nama,email) SELECT nama,email FROM users WHERE id_user=:id ON CONFLICT(email) DO UPDATE SET nama=EXCLUDED.nama RETURNING id_admin');$admin->execute(['id'=>$userId]);$adminId=$admin->fetchColumn();
        if($adminId===false)throw new \RuntimeException('Akun admin tidak ditemukan untuk pencatatan audit.');
        $log=$db->prepare('INSERT INTO admin_activity_log(admin_id,aksi,target_jenis,target_id,target_nama,keputusan,alasan) VALUES(:admin,:action,:type,:target,:name,:decision,:reason)');
        $log->execute(['admin'=>(int)$adminId,'action'=>$action,'type'=>$targetType,'target'=>$targetId,'name'=>mb_substr($targetName,0,200),'decision'=>$decision,'reason'=>$reason]);
    }
}
