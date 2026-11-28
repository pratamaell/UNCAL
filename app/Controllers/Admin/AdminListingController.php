<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Auth;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Session;
use App\Core\Exceptions\NotFoundException;
use App\Services\AdminAuditService;
use Throwable;

final class AdminListingController extends Controller
{
    public function index(Request $request): \App\Core\Response
    {
        $q=trim((string)$request->query('q',''));
        $status=(string)$request->query('status','');
        if(!in_array($status,['','pending','terverifikasi','ditolak','dihapus'],true))$status='';
        $archiveFilter=$status==='dihapus'?'IS NOT NULL':'IS NULL';
        $statusFilter=$status==='dihapus'?'':$status;
        $sql="SELECT 'wisata'::text jenis,w.id_wisata id,w.nama,k.nama_kategori,w.status_verifikasi status,w.kecamatan,w.dilihat_count,w.archived_at FROM tempat_wisata w JOIN kategori k USING(id_kategori) WHERE w.archived_at {$archiveFilter} AND (:s1='' OR w.status_verifikasi::text=:s2) AND (:q1='' OR w.nama ILIKE :q2)
            UNION ALL SELECT 'umkm',m.id_umkm,m.nama_usaha,k.nama_kategori,m.status_verifikasi,m.kecamatan,m.dilihat_count,m.archived_at FROM umkm m JOIN kategori k USING(id_kategori) WHERE m.archived_at {$archiveFilter} AND (:s3='' OR m.status_verifikasi::text=:s4) AND (:q3='' OR m.nama_usaha ILIKE :q4)";
        $params=['s1'=>$statusFilter,'s2'=>$statusFilter,'q1'=>$q,'q2'=>'%'.$q.'%','s3'=>$statusFilter,'s4'=>$statusFilter,'q3'=>$q,'q4'=>'%'.$q.'%'];
        $page=max(1,(int)$request->query('page',1));
        $listingPage=Paginator::fromQuery($sql,$params,$page,20,Database::connection());
        return $this->view('admin/listings',['items'=>$listingPage->items,'paginator'=>$listingPage,'q'=>$q,'status'=>$status]);
    }

    public function show(Request $request,string $type,string $id): \App\Core\Response
    {
        $table=$type==='wisata'?'tempat_wisata':($type==='umkm'?'umkm':null);
        $pk=$type==='wisata'?'id_wisata':'id_umkm';
        $nameColumn=$type==='wisata'?'nama':'nama_usaha';
        if(!$table||(int)$id<1)throw new NotFoundException('Listing tidak ditemukan.');
        $db=Database::connection();
        $q=$db->prepare("SELECT x.*,x.{$nameColumn} nama,k.nama_kategori,u.nama pemilik_nama,u.email pemilik_email,(SELECT round(avg(r.rating)::numeric,1) FROM ulasan r WHERE r.id_{$type}=x.{$pk} AND r.status='terverifikasi') rating FROM {$table} x JOIN kategori k USING(id_kategori) LEFT JOIN users u ON u.id_user=x.owner_user_id WHERE x.{$pk}=:id");
        $q->execute(['id'=>(int)$id]);$listing=$q->fetch();
        if(!$listing)throw new NotFoundException('Listing tidak ditemukan.');
        $photos=$db->prepare('SELECT path,alt_text FROM listing_foto WHERE jenis=:type AND target_id=:id ORDER BY urutan,id_foto');
        $photos->execute(['type'=>$type,'id'=>(int)$id]);
        $reviews=$db->prepare("SELECT r.rating,r.komentar,r.created_at,u.nama FROM ulasan r JOIN users u USING(id_user) WHERE r.id_{$type}=:id AND COALESCE(r.status,'terverifikasi')='terverifikasi' ORDER BY r.created_at DESC LIMIT 5");
        $reviews->execute(['id'=>(int)$id]);
        return $this->view('admin/listing-detail',['listing'=>$listing,'type'=>$type,'id'=>(int)$id,'photos'=>$photos->fetchAll(),'reviews'=>$reviews->fetchAll()]);
    }

    public function archive(Request $request,string $type,string $id): \App\Core\Response
    {
        return $this->setArchived($type,(int)$id,true);
    }

    public function edit(Request $request,string $type,string $id): \App\Core\Response
    {
        [$table,$pk,$nameColumn]=$this->listingTarget($type,(int)$id);
        $db=Database::connection();$q=$db->prepare("SELECT x.*,x.{$nameColumn} nama FROM {$table} x WHERE x.{$pk}=:id");$q->execute(['id'=>(int)$id]);$item=$q->fetch();
        if(!$item)throw new NotFoundException('Listing tidak ditemukan.');
        return $this->view('admin/listing-edit',['item'=>$item,'type'=>$type,'id'=>(int)$id,'categories'=>(new \App\Models\Listing())->categories()]);
    }

    public function update(Request $request,string $type,string $id): \App\Core\Response
    {
        [$table,$pk,$nameColumn]=$this->listingTarget($type,(int)$id);$data=$request->input();
        $name=trim((string)($data['nama']??''));$category=(int)($data['id_kategori']??0);$description=trim((string)($data['deskripsi']??''));$address=trim((string)($data['alamat']??''));$district=trim((string)($data['kecamatan']??''));$lat=trim((string)($data['latitude']??''));$lng=trim((string)($data['longitude']??''));
        (new \App\Core\Validator(['nama'=>$name,'alamat'=>$address,'kecamatan'=>$district]))->required('nama','Nama')->max('nama',150,'Nama')->required('alamat','Alamat')->max('alamat',500,'Alamat')->required('kecamatan','Kecamatan')->max('kecamatan',100,'Kecamatan')->max('deskripsi',4000,'Deskripsi')->throwIfInvalid();
        if($category<1)throw new \App\Core\Exceptions\ValidationException(['id_kategori'=>'Pilih kategori yang tersedia.']);
        if(($lat!==''&&!is_numeric($lat))||($lng!==''&&!is_numeric($lng))||($lat!==''&&((float)$lat < -90||(float)$lat>90))||($lng!==''&&((float)$lng < -180||(float)$lng>180)))throw new \App\Core\Exceptions\ValidationException(['koordinat'=>'Koordinat latitude/longitude tidak valid.']);
        $db=Database::connection();$db->beginTransaction();
        try{
            $q=$db->prepare("SELECT status_verifikasi FROM {$table} WHERE {$pk}=:id FOR UPDATE");$q->execute(['id'=>(int)$id]);$status=$q->fetchColumn();if($status===false)throw new NotFoundException('Listing tidak ditemukan.');
            $categoryCheck=$db->prepare('SELECT 1 FROM kategori WHERE id_kategori=:id');$categoryCheck->execute(['id'=>$category]);if(!$categoryCheck->fetchColumn())throw new \App\Core\Exceptions\ValidationException(['id_kategori'=>'Kategori tidak tersedia.']);
            if($status==='terverifikasi'){$photo=$db->prepare('SELECT 1 FROM listing_foto WHERE jenis=:type AND target_id=:id LIMIT 1');$photo->execute(['type'=>$type,'id'=>(int)$id]);if($lat===''||$lng===''||!$photo->fetchColumn())throw new \App\Core\Exceptions\ValidationException(['listing'=>'Listing terbit wajib tetap memiliki koordinat lengkap dan minimal satu foto.']);}
            if($type==='wisata'){
                $price=(string)($data['harga']??'');if($price===''||!is_numeric($price)||(float)$price<0)throw new \App\Core\Exceptions\ValidationException(['harga'=>'Harga tiket harus berupa angka Rp 0 atau lebih.']);
                $contact=trim((string)($data['kontak']??''));$sql="UPDATE {$table} SET {$nameColumn}=:name,id_kategori=:category,deskripsi=:description,alamat=:address,kecamatan=:district,latitude=:lat,longitude=:lng,telepon=:contact,harga_tiket=:price WHERE {$pk}=:id";
                $params=['name'=>$name,'category'=>$category,'description'=>$description?:null,'address'=>$address,'district'=>$district,'lat'=>$lat===''?null:(float)$lat,'lng'=>$lng===''?null:(float)$lng,'contact'=>$contact?:null,'price'=>(float)$price,'id'=>(int)$id];
            }else{
                $min=(string)($data['harga_min']??'');$max=(string)($data['harga_max']??'');if($min===''||$max===''||!is_numeric($min)||!is_numeric($max)||(float)$min<0||(float)$max<(float)$min)throw new \App\Core\Exceptions\ValidationException(['harga_max'=>'Rentang harga harus valid dan maksimum tidak boleh lebih kecil dari minimum.']);
                $contact=trim((string)($data['kontak']??''));if($contact===''||mb_strlen($contact)>30)throw new \App\Core\Exceptions\ValidationException(['kontak'=>'Kontak usaha wajib diisi, maksimal 30 karakter.']);
                $known=($data['harga_diketahui']??'0')==='1';$sql="UPDATE {$table} SET {$nameColumn}=:name,id_kategori=:category,deskripsi=:description,alamat=:address,kecamatan=:district,latitude=:lat,longitude=:lng,kontak=:contact,harga_min=:min,harga_max=:max,harga_diketahui=:known WHERE {$pk}=:id";
                $params=['name'=>$name,'category'=>$category,'description'=>$description?:null,'address'=>$address,'district'=>$district,'lat'=>$lat===''?null:(float)$lat,'lng'=>$lng===''?null:(float)$lng,'contact'=>$contact,'min'=>(float)$min,'max'=>(float)$max,'known'=>$known?'true':'false','id'=>(int)$id];
            }
            $db->prepare($sql)->execute($params);(new AdminAuditService())->record($db,(int)Auth::id(),'listing_diedit_admin',$type,(int)$id,$name,'diperbarui',null);$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        Session::flash('success','Informasi listing berhasil diperbarui.');return $this->redirect('/admin/listing/'.$type.'/'.(int)$id);
    }

    /** @return array{string,string,string} */
    private function listingTarget(string $type,int $id): array
    {
        if($id<1||!in_array($type,['wisata','umkm'],true))throw new NotFoundException('Listing tidak ditemukan.');
        return $type==='wisata'?['tempat_wisata','id_wisata','nama']:['umkm','id_umkm','nama_usaha'];
    }

    public function restore(Request $request,string $type,string $id): \App\Core\Response
    {
        return $this->setArchived($type,(int)$id,false);
    }

    private function setArchived(string $type,int $id,bool $archive): \App\Core\Response
    {
        $table=$type==='wisata'?'tempat_wisata':($type==='umkm'?'umkm':null);
        $pk=$type==='wisata'?'id_wisata':'id_umkm';
        $nameColumn=$type==='wisata'?'nama':'nama_usaha';
        if(!$table||$id<1)throw new NotFoundException('Listing tidak ditemukan.');
        $db=Database::connection();$db->beginTransaction();
        try{
            $q=$db->prepare("SELECT {$nameColumn} nama,archived_at FROM {$table} WHERE {$pk}=:id FOR UPDATE");
            $q->execute(['id'=>$id]);$listing=$q->fetch();
            if(!$listing)throw new NotFoundException('Listing tidak ditemukan.');
            if($archive && $listing['archived_at']===null){$db->prepare("UPDATE {$table} SET archived_at=now() WHERE {$pk}=:id")->execute(['id'=>$id]);}
            elseif(!$archive && $listing['archived_at']!==null){$db->prepare("UPDATE {$table} SET archived_at=NULL WHERE {$pk}=:id")->execute(['id'=>$id]);}
            (new AdminAuditService())->record($db,(int)Auth::id(),$archive?'listing_dihapus':'listing_dipulihkan',$type,$id,(string)$listing['nama'],$archive?'dihapus':'dipulihkan',null);
            $db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        Session::flash('success',$archive?'Listing dihapus dari katalog publik. Arsipnya masih bisa dipulihkan.':'Listing berhasil dipulihkan ke katalog.');
        return $this->redirect('/admin/listing'.($archive?'':'?status=dihapus'));
    }
}
