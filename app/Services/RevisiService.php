<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;
use App\Core\Exceptions\ValidationException;

final class RevisiService
{
    private const ALLOWED=['nama','alamat','kecamatan','latitude','longitude','id_kategori'];

    public function submit(int $userId,string $type,int $id,array $changes): void
    {
        if(!in_array($type,['wisata','umkm'],true))throw new ValidationException(['jenis'=>'Jenis listing tidak valid.']);
        $changes=array_intersect_key($changes,array_flip(self::ALLOWED));
        if(!$changes)return;
        if(isset($changes['nama'])){
            $changes['nama']=trim((string)$changes['nama']);
            if($changes['nama']===''||mb_strlen($changes['nama'])>150)throw new ValidationException(['nama'=>'Nama wajib diisi dan maksimal 150 karakter.']);
        }
        if(isset($changes['alamat'])&&mb_strlen((string)$changes['alamat'])>500)throw new ValidationException(['alamat'=>'Alamat maksimal 500 karakter.']);
        if(isset($changes['kecamatan'])&&mb_strlen((string)$changes['kecamatan'])>100)throw new ValidationException(['kecamatan'=>'Kecamatan maksimal 100 karakter.']);
        foreach(['latitude'=>[-90,90],'longitude'=>[-180,180]] as $field=>[$min,$max]){
            if(array_key_exists($field,$changes)){
                $value=trim((string)$changes[$field]);
                if($value!==''&&!is_numeric($value))throw new ValidationException([$field=>'Koordinat tidak valid.']);
                if($value===''||$value===null)$changes[$field]=null;
                else{ $number=(float)$value;if($number<$min||$number>$max)throw new ValidationException([$field=>'Koordinat di luar rentang yang diizinkan.']);$changes[$field]=$number; }
            }
        }
        if(isset($changes['id_kategori'])){
            if(!ctype_digit((string)$changes['id_kategori']))throw new ValidationException(['id_kategori'=>'Kategori tidak valid.']);
            $q=Database::connection()->prepare('SELECT 1 FROM kategori WHERE id_kategori=:id');$q->execute(['id'=>(int)$changes['id_kategori']]);
            if(!$q->fetchColumn())throw new ValidationException(['id_kategori'=>'Kategori tidak tersedia.']);
            $changes['id_kategori']=(int)$changes['id_kategori'];
        }
        $db=Database::connection();$ownsTransaction=!$db->inTransaction();if($ownsTransaction)$db->beginTransaction();
        try{
            $q=$db->prepare("SELECT id_revisi,perubahan FROM listing_revisi WHERE user_id=:user AND jenis=:type AND target_id=:id AND status='pending' ORDER BY created_at DESC LIMIT 1 FOR UPDATE");
            $q->execute(['user'=>$userId,'type'=>$type,'id'=>$id]);$pending=$q->fetch();
            if($pending){$previous=is_array($pending['perubahan'])?$pending['perubahan']:(json_decode((string)$pending['perubahan'],true)?:[]);$changes=array_merge($previous,$changes);$q=$db->prepare('UPDATE listing_revisi SET perubahan=CAST(:changes AS jsonb),created_at=now() WHERE id_revisi=:id');$q->execute(['changes'=>json_encode($changes,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE),'id'=>$pending['id_revisi']]);}
            else{$q=$db->prepare("INSERT INTO listing_revisi(user_id,jenis,target_id,perubahan) VALUES(:user,:type,:id,CAST(:changes AS jsonb))");$q->execute(['user'=>$userId,'type'=>$type,'id'=>$id,'changes'=>json_encode($changes,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);}
            if($ownsTransaction)$db->commit();
        }catch(\Throwable $e){if($ownsTransaction&&$db->inTransaction())$db->rollBack();throw $e;}
        (new NotifikasiService())->sendToRole('admin','klaim','Revisi listing menunggu tinjauan','Ada perubahan identitas listing untuk ditinjau admin.');
    }

    public function pendingForListing(string $type,int $id): ?array
    {
        $q=Database::connection()->prepare("SELECT id_revisi,perubahan,created_at FROM listing_revisi WHERE jenis=:type AND target_id=:id AND status='pending' ORDER BY created_at DESC LIMIT 1");
        $q->execute(['type'=>$type,'id'=>$id]);$row=$q->fetch();
        if(!$row)return null;
        if(is_string($row['perubahan']))$row['perubahan']=json_decode($row['perubahan'],true)?:[];
        return $row;
    }
}
