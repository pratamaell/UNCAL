<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Database;
use App\Core\Exceptions\NotFoundException;
use App\Core\Exceptions\ValidationException;

final class AksesListingService
{
    private const TYPES=['wisata'=>['tempat_wisata','id_wisata'],'umkm'=>['umkm','id_umkm']];

    public function forUser(int $userId):array
    {
        $q=Database::connection()->prepare("SELECT c.id_klaim,c.jenis,c.target_id,c.nama_pengelola,c.telepon_aktif,c.bukti,c.catatan,c.status,c.created_at,COALESCE(w.nama,m.nama_usaha,'Listing tidak tersedia') nama_listing FROM klaim_listing c LEFT JOIN tempat_wisata w ON c.jenis='wisata' AND w.id_wisata=c.target_id LEFT JOIN umkm m ON c.jenis='umkm' AND m.id_umkm=c.target_id WHERE c.user_id=:user ORDER BY c.created_at DESC");
        $q->execute(['user'=>$userId]);return$q->fetchAll();
    }

    public function availableListings(string $search=''):array
    {
        $search=trim($search);$where=$search!==''?' AND (lower(name) LIKE lower(:search1) OR lower(category) LIKE lower(:search2) OR lower(coalesce(kecamatan,\'\')) LIKE lower(:search3))':'';
        $sql="SELECT * FROM (SELECT 'wisata'::text jenis,w.id_wisata id,w.nama name,k.nama_kategori category,w.kecamatan,(SELECT path FROM listing_foto f WHERE f.jenis='wisata' AND f.target_id=w.id_wisata ORDER BY f.urutan,f.id_foto LIMIT 1) foto FROM tempat_wisata w JOIN kategori k USING(id_kategori) WHERE w.status_verifikasi='terverifikasi' AND w.archived_at IS NULL AND w.owner_user_id IS NULL AND NOT EXISTS(SELECT 1 FROM klaim_listing c WHERE c.jenis='wisata' AND c.target_id=w.id_wisata AND c.status='pending') UNION ALL SELECT 'umkm',m.id_umkm,m.nama_usaha,k.nama_kategori,m.kecamatan,(SELECT path FROM listing_foto f WHERE f.jenis='umkm' AND f.target_id=m.id_umkm ORDER BY f.urutan,f.id_foto LIMIT 1) FROM umkm m JOIN kategori k USING(id_kategori) WHERE m.status_verifikasi='terverifikasi' AND m.archived_at IS NULL AND m.owner_user_id IS NULL AND NOT EXISTS(SELECT 1 FROM klaim_listing c WHERE c.jenis='umkm' AND c.target_id=m.id_umkm AND c.status='pending')) available WHERE true{$where} ORDER BY name LIMIT 100";
        $q=Database::connection()->prepare($sql);if($search!==''){$term='%'.str_replace(['%','_'],['\\%','\\_'],$search).'%';$q->execute(['search1'=>$term,'search2'=>$term,'search3'=>$term]);}else$q->execute();return$q->fetchAll();
    }

    public function submit(int $userId,string $type,int $id,string $proof,string $name,string $phone,string $note=''):void
    {
        if(!isset(self::TYPES[$type]))throw new ValidationException(['jenis'=>'Jenis listing tidak valid.']);
        if($proof==='')throw new ValidationException(['bukti'=>'Bukti kewenangan wajib diunggah.']);
        $name=trim($name);$phone=trim($phone);$note=trim($note);
        if($name===''||mb_strlen($name)>160)throw new ValidationException(['nama_pengelola'=>'Nama wajib diisi, maksimal 160 karakter.']);
        if(!preg_match('/^\+?[0-9][0-9\s().-]{7,19}$/',$phone))throw new ValidationException(['telepon_aktif'=>'Masukkan nomor telepon aktif yang valid.']);
        if(mb_strlen($note)>1000)throw new ValidationException(['catatan'=>'Catatan maksimal 1.000 karakter.']);
        [$table,$pk]=self::TYPES[$type];$db=Database::connection();$db->beginTransaction();
        try{
            $q=$db->prepare("SELECT owner_user_id FROM {$table} WHERE {$pk}=:id AND status_verifikasi='terverifikasi' FOR UPDATE");$q->execute(['id'=>$id]);$owner=$q->fetchColumn();
            if($owner===false)throw new NotFoundException('Listing terverifikasi tidak ditemukan.');
            if($owner!==null)throw new ValidationException(['listing'=>'Listing ini sudah terhubung ke akun pengelola.']);
            $q=$db->prepare("SELECT 1 FROM klaim_listing WHERE jenis=:type AND target_id=:id AND status='pending' LIMIT 1");$q->execute(['type'=>$type,'id'=>$id]);
            if($q->fetchColumn())throw new ValidationException(['listing'=>'Permintaan akses listing ini sedang ditinjau admin.']);
            $q=$db->prepare("INSERT INTO klaim_listing(user_id,jenis,target_id,bukti,catatan,nama_pengelola,telepon_aktif,status) VALUES(:user,:type,:id,:proof,:note,:name,:phone,'pending')");
            $q->execute(['user'=>$userId,'type'=>$type,'id'=>$id,'proof'=>$proof,'note'=>$note?:null,'name'=>$name,'phone'=>$phone]);
            (new NotifikasiService())->sendToRole('admin','klaim','Permintaan akses listing','Ada permintaan penautan akun pengelola ke listing untuk diverifikasi.');
            $db->commit();
        }catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw$e;}
    }

    public static function statusLabel(string $status):string{return match($status){'pending'=>'Menunggu verifikasi','approved','terverifikasi'=>'Akses diberikan','rejected','ditolak'=>'Tidak disetujui',default=>'Status tidak diketahui'};}
}
