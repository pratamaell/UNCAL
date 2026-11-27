<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;
use App\Core\Exceptions\NotFoundException;

final class PengelolaListingService
{
    private const TYPES=['wisata'=>['tempat_wisata','id_wisata','nama'],'umkm'=>['umkm','id_umkm','nama_usaha']];

    public function allForUser(int $userId): array
    {
        $q=Database::connection()->prepare("SELECT 'wisata'::text jenis,id_wisata id,nama,status_verifikasi,crowd_status,crowd_updated_at,created_at FROM tempat_wisata WHERE owner_user_id=:user UNION ALL SELECT 'umkm',id_umkm,nama_usaha,status_verifikasi,'normal'::varchar,NULL::timestamptz,created_at FROM umkm WHERE owner_user_id=:user_umkm ORDER BY nama");
        $q->execute(['user'=>$userId,'user_umkm'=>$userId]);return $q->fetchAll();
    }

    public function find(string $type,int $id,int $userId,bool $admin=false): array
    {
        if(!isset(self::TYPES[$type]))throw new NotFoundException('Jenis listing tidak ditemukan.');
        [$table,$pk,$name]=self::TYPES[$type];
        $sql="SELECT x.*,x.{$name} nama_listing,k.nama_kategori FROM {$table} x JOIN kategori k USING(id_kategori) WHERE x.{$pk}=:id";
        $params=['id'=>$id];
        if(!$admin){$sql.=' AND x.owner_user_id=:owner';$params['owner']=$userId;}
        $q=Database::connection()->prepare($sql);$q->execute($params);$row=$q->fetch();
        if(!$row)throw new NotFoundException('Listing tidak ditemukan atau bukan milik akun ini.');
        return $row;
    }

    public function products(int $umkmId): array
    {
        $q=Database::connection()->prepare('SELECT id_produk,nama,deskripsi,harga,tersedia FROM produk WHERE id_umkm=:id ORDER BY tersedia DESC,nama');$q->execute(['id'=>$umkmId]);return $q->fetchAll();
    }
}
