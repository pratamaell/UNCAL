<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;
use App\Core\Exceptions\NotFoundException;
use App\Core\Exceptions\ValidationException;

final class KeramaianService
{
    public function display(?string $status,?string $updatedAt): array
    {
        if(!$updatedAt||strtotime($updatedAt)<time()-86400)return ['label'=>'Belum diperbarui','fresh'=>false,'status'=>null];
        $status=in_array($status,['sepi','normal','padat'],true)?$status:'normal';
        $labels=['sepi'=>'Sepi','normal'=>'Normal','padat'=>'Padat'];
        return ['label'=>$labels[$status],'fresh'=>true,'status'=>$status];
    }

    public function alternatives(string $type,int $categoryId,int $excludeId): array
    {
        if(!in_array($type,['wisata','umkm'],true))return [];
        $table=$type==='wisata'?'tempat_wisata':'umkm';$pk=$type==='wisata'?'id_wisata':'id_umkm';$name=$type==='wisata'?'nama':'nama_usaha';
        $crowd=$type==='wisata' ? "AND (crowd_status<>'padat' OR crowd_updated_at IS NULL OR crowd_updated_at<now()-interval '24 hours')" : '';
        $q=Database::connection()->prepare("SELECT {$pk} id,{$name} nama,alamat,kecamatan FROM {$table} WHERE id_kategori=:category AND {$pk}<>:id AND status_verifikasi='terverifikasi' AND archived_at IS NULL {$crowd} ORDER BY created_at DESC LIMIT 3");
        $q->execute(['category'=>$categoryId,'id'=>$excludeId]);return $q->fetchAll();
    }

    public function update(string $type,int $id,int $userId,string $status,bool $admin=false): void
    {
        if($type!=='wisata')throw new ValidationException(['jenis'=>'Pembaruan keramaian hanya tersedia untuk tempat wisata.']);
        if(!in_array($status,['sepi','normal','padat'],true))throw new ValidationException(['status'=>'Pilih status Sepi, Normal, atau Padat.']);
        $db=Database::connection();$db->beginTransaction();
        try{
            $sql="UPDATE tempat_wisata SET crowd_status=:status,crowd_updated_at=now() WHERE id_wisata=:id AND status_verifikasi='terverifikasi' AND archived_at IS NULL";
            $params=['status'=>$status,'id'=>$id];
            if(!$admin){$sql.=' AND owner_user_id=:owner';$params['owner']=$userId;}
            $q=$db->prepare($sql);$q->execute($params);
            if($q->rowCount()!==1)throw new NotFoundException('Tempat wisata milik akun ini tidak ditemukan atau belum terverifikasi.');
            $log=$db->prepare('INSERT INTO crowd_status_log(jenis,target_id,user_id,status) VALUES(\'wisata\',:id,:user,:status)');
            $log->execute(['id'=>$id,'user'=>$userId,'status'=>$status]);
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }

    public function history(string $type,int $id,int $limit=12): array
    {
        if(!in_array($type,['wisata','umkm'],true))return [];
        $limit=max(1,min(50,$limit));$q=Database::connection()->prepare("SELECT status,created_at FROM crowd_status_log WHERE jenis=:type AND target_id=:id ORDER BY created_at DESC LIMIT {$limit}");
        $q->execute(['type'=>$type,'id'=>$id]);return $q->fetchAll();
    }
}
