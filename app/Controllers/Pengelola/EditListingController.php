<?php
declare(strict_types=1);
namespace App\Controllers\Pengelola;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Exceptions\ValidationException;
use App\Core\Request;
use App\Core\Session;
use App\Core\Uploader;
use App\Models\Listing;
use App\Services\KeramaianService;
use App\Services\FasilitasListing;
use App\Services\JamOperasional;
use App\Services\PengelolaListingService;
use App\Services\RevisiService;
use Throwable;

final class EditListingController extends Controller
{
    public function edit(Request $request,string $type,string $id): \App\Core\Response
    {
        $admin=Auth::role()==='admin';$service=new PengelolaListingService();
        $item=$service->find($type,(int)$id,(int)Auth::id(),$admin);
        $products=$type==='umkm'?$service->products((int)$id):[];$q=Database::connection()->prepare('SELECT id_foto,path,alt_text FROM listing_foto WHERE jenis=:type AND target_id=:id ORDER BY urutan,id_foto');$q->execute(['type'=>$type,'id'=>(int)$id]);$photos=$q->fetchAll();
        $pending=(new RevisiService())->pendingForListing($type,(int)$id);
        return $this->view('pengelola/edit-listing',['item'=>$item,'products'=>$products,'photos'=>$photos,'hours'=>JamOperasional::decode($item['jam_operasional_detail']??'{}'),'facilities'=>FasilitasListing::decode($item['fasilitas']??[]),'pending'=>$pending,'type'=>$type,'categories'=>(new Listing())->categories()]);
    }

    public function update(Request $request,string $type,string $id): \App\Core\Response
    {
        $isAdmin=Auth::role()==='admin';$service=new PengelolaListingService();$item=$service->find($type,(int)$id,(int)Auth::id(),$isAdmin);
        $input=$request->input();if(!is_array($input))throw new ValidationException(['form'=>'Data formulir tidak valid.']);
        $changes=$this->identityChanges($type,$item,$input);
        $revisionService=new RevisiService();$pending=$revisionService->pendingForListing($type,(int)$id);
        if($pending){$currentValues=['nama'=>$item['nama_listing'],'alamat'=>$item['alamat']??null,'kecamatan'=>$item['kecamatan']??null,'latitude'=>$item['latitude']??null,'longitude'=>$item['longitude']??null,'id_kategori'=>(int)$item['id_kategori']];foreach(($pending['perubahan']??[]) as $field=>$value)if(!array_key_exists($field,$changes)&&array_key_exists($field,$currentValues))$changes[$field]=$currentValues[$field];}
        $operations=$this->validateOperations($type,$item,$input);
        $photos=$this->uploadPhotos($request);
        $existingPhotoCount=0;if($photos){$q=Database::connection()->prepare('SELECT count(*) FROM listing_foto WHERE jenis=:type AND target_id=:id');$q->execute(['type'=>$type,'id'=>(int)$id]);$existingPhotoCount=(int)$q->fetchColumn();if($existingPhotoCount+count($photos)>5){foreach($photos as $photo){$local=BASE_PATH.'/public'.$photo;if(is_file($local))@unlink($local);}throw new ValidationException(['fotos'=>'Listing sudah memiliki '.$existingPhotoCount.' foto. Pilih maksimal '.max(0,5-$existingPhotoCount).' foto tambahan.']);}}

        $db=Database::connection();$db->beginTransaction();
        try{
            if($changes)$revisionService->submit((int)Auth::id(),$type,(int)$id,$changes);
            $this->saveOperations($db,$type,(int)$id,(int)Auth::id(),$isAdmin,$item,$operations);
            if($type==='umkm')$this->saveProducts($db,(int)$id,$input['produk']??[],$input['produk_baru']??[]);
            if($photos){$q=$db->prepare('INSERT INTO listing_foto(jenis,target_id,path,alt_text,urutan) VALUES(:type,:id,:path,:alt,:order)');foreach($photos as $index=>$photo)$q->execute(['type'=>$type,'id'=>(int)$id,'path'=>$photo,'alt'=>trim((string)($input['nama']??$item['nama_listing'])),'order'=>$existingPhotoCount+$index]);}
            if($type==='wisata'&&isset($operations['crowd_status'])&&$operations['crowd_status']!==($item['crowd_status']??'normal')){
                $q=$db->prepare("INSERT INTO crowd_status_log(jenis,target_id,user_id,status) VALUES('wisata',:id,:user,:status)");$q->execute(['id'=>(int)$id,'user'=>(int)Auth::id(),'status'=>$operations['crowd_status']]);
            }
            $db->commit();
        }catch(Throwable $e){
            if($db->inTransaction())$db->rollBack();
            foreach($photos as $photo){$local=BASE_PATH.'/public'.$photo;if(is_file($local))@unlink($local);}
            throw $e;
        }
        Session::flash('success',$changes?'Data operasional diperbarui. Nama/alamat/koordinat/kategori masuk antrean admin; data lama tetap tayang sampai disetujui.':'Data listing berhasil diperbarui.');
        return $this->redirect("/pengelola/listing/{$type}/{$id}");
    }

    private function identityChanges(string $type,array $item,array $data): array
    {
        $changes=[];$currentName=(string)$item['nama_listing'];$name=trim((string)($data['nama']??''));
        if($name===''||mb_strlen($name)>150)throw new ValidationException(['nama'=>'Nama wajib diisi dan maksimal 150 karakter.']);
        if($name!==$currentName)$changes['nama']=$name;
        foreach(['alamat'=>500,'kecamatan'=>100] as $field=>$max){
            $value=trim((string)($data[$field]??''));$current=trim((string)($item[$field]??''));
            if(mb_strlen($value)>$max)throw new ValidationException([$field=>ucfirst($field)." maksimal {$max} karakter."]);
            if($value!==$current)$changes[$field]=$value;
        }
        foreach(['latitude'=>[-90,90],'longitude'=>[-180,180]] as $field=>[$min,$max]){
            $raw=trim((string)($data[$field]??''));$current=$item[$field]===null?'':(string)$item[$field];
            if($raw!==''&&!is_numeric($raw))throw new ValidationException([$field=>'Koordinat harus berupa angka.']);
            if($raw!==''&&((float)$raw<$min||(float)$raw>$max))throw new ValidationException([$field=>'Koordinat di luar rentang yang diizinkan.']);
            if(($raw===''?'':(string)(float)$raw)!==($current===''?'':(string)(float)$current))$changes[$field]=$raw===''?null:(float)$raw;
        }
        $category=(string)($data['id_kategori']??'');
        if(!ctype_digit($category))throw new ValidationException(['id_kategori'=>'Pilih kategori yang valid.']);
        if((int)$category!==(int)$item['id_kategori'])$changes['id_kategori']=(int)$category;
        return $changes;
    }

    private function validateOperations(string $type,array $item,array $data): array
    {
        $out=['deskripsi'=>trim((string)($data['deskripsi']??'')),'jam_operasional_detail'=>JamOperasional::normalize($data['jam']??[]),'fasilitas'=>FasilitasListing::normalize($data['fasilitas']??[]),'ramah_muslim'=>($data['ramah_muslim']??'')==='1'];
        $hasOpenDay=(bool)array_filter($out['jam_operasional_detail'],static fn(array $day):bool=>$day['aktif']);$storedDetail=$item['jam_operasional_detail']??'{}';$decodedDetail=is_string($storedDetail)?json_decode($storedDetail,true):$storedDetail;
        if(!$hasOpenDay&&!empty($item['jam_operasional'])&&empty($decodedDetail)){$out['jam_operasional']=$item['jam_operasional'];$out['jam_operasional_json']='{}';}else{$out['jam_operasional']=JamOperasional::summary($out['jam_operasional_detail']);$out['jam_operasional_json']=json_encode($out['jam_operasional_detail'],JSON_THROW_ON_ERROR);}
        $out['fasilitas_pg']=$this->pgTextArray($out['fasilitas']);
        if(mb_strlen($out['deskripsi'])>4000)throw new ValidationException(['deskripsi'=>'Deskripsi maksimal 4.000 karakter.']);
        if($type==='wisata'){
            $price=$data['harga_tiket']??'';if($price!==''&&!is_numeric($price))throw new ValidationException(['harga_tiket'=>'Harga tiket harus berupa angka.']);
            $out['harga_tiket']=max(0,(float)($price===''?0:$price));
            $out['telepon']=trim((string)($data['telepon']??''));
            if(mb_strlen($out['telepon'])>30)throw new ValidationException(['telepon'=>'Kontak maksimal 30 karakter.']);
            $out['crowd_status']=(string)($data['crowd_status']??$item['crowd_status']??'normal');
            if(!in_array($out['crowd_status'],['sepi','normal','padat'],true))throw new ValidationException(['crowd_status'=>'Status keramaian tidak valid.']);
        }else{
            $min=$data['harga_min']??'';$max=$data['harga_max']??'';
            if(($min!==''&&!is_numeric($min))||($max!==''&&!is_numeric($max)))throw new ValidationException(['harga'=>'Rentang harga harus berupa angka.']);
            $out['harga_min']=max(0,(int)($min===''?0:$min));$out['harga_max']=max(0,(int)($max===''?0:$max));
            if($out['harga_max']<$out['harga_min'])throw new ValidationException(['harga_max'=>'Harga maksimum harus lebih besar atau sama dengan harga minimum.']);
            $out['harga_diketahui']=($data['harga_diketahui']??'0')==='1'?'true':'false';
            $out['kontak']=trim((string)($data['kontak']??''));
            if(mb_strlen($out['kontak'])>30)throw new ValidationException(['kontak'=>'Kontak usaha maksimal 30 karakter.']);
            $halal=(string)($data['halal_status']??'belum_diketahui');
            $out['halal_status']=in_array($halal,['klaim_pemilik','belum_diketahui'],true)?$halal:'belum_diketahui';
        }
        return $out;
    }

    private function saveOperations(\PDO $db,string $type,int $id,int $userId,bool $admin,array $current,array $data): void
    {
        if($type==='wisata'){
            $sql='UPDATE tempat_wisata SET deskripsi=:description,jam_operasional=:hours,jam_operasional_detail=CAST(:hours_detail AS jsonb),fasilitas=CAST(:facilities AS text[]),ramah_muslim=:muslim,harga_tiket=:price,telepon=:phone,crowd_status=:crowd,crowd_updated_at=CASE WHEN crowd_status<>:crowd_changed THEN now() ELSE crowd_updated_at END WHERE id_wisata=:id';
            $params=['description'=>$data['deskripsi']?:null,'hours'=>$data['jam_operasional'],'hours_detail'=>$data['jam_operasional_json'],'facilities'=>$data['fasilitas_pg'],'muslim'=>$data['ramah_muslim']?'true':'false','price'=>$data['harga_tiket'],'phone'=>$data['telepon']?:null,'crowd'=>$data['crowd_status'],'crowd_changed'=>$data['crowd_status'],'id'=>$id];
            if(!$admin){$sql.=' AND owner_user_id=:owner';$params['owner']=$userId;}
        }else{
            $sql='UPDATE umkm SET deskripsi=:description,jam_operasional=:hours,jam_operasional_detail=CAST(:hours_detail AS jsonb),fasilitas=CAST(:facilities AS text[]),ramah_muslim=:muslim,harga_min=:min,harga_max=:max,harga_diketahui=:known,kontak=:contact,halal_status=:halal WHERE id_umkm=:id';
            $params=['description'=>$data['deskripsi']?:null,'hours'=>$data['jam_operasional'],'hours_detail'=>$data['jam_operasional_json'],'facilities'=>$data['fasilitas_pg'],'muslim'=>$data['ramah_muslim']?'true':'false','min'=>$data['harga_min'],'max'=>$data['harga_max'],'known'=>$data['harga_diketahui'],'contact'=>$data['kontak'],'halal'=>$data['halal_status'],'id'=>$id];
            if(!$admin){$sql.=' AND owner_user_id=:owner';$params['owner']=$userId;}
        }
        $q=$db->prepare($sql);$q->execute($params);
        if($q->rowCount()!==1)throw new \App\Core\Exceptions\NotFoundException('Listing tidak ditemukan atau akses tidak diizinkan.');
    }

    private function uploadPhotos(Request $request):array
    {
        $files=$request->file('fotos')??$request->file('foto');if(!$files)return[];$list=[];
        if(is_array($files['name']??null)){foreach($files['name'] as $i=>$name)$list[]=['name'=>$name,'type'=>$files['type'][$i]??'','tmp_name'=>$files['tmp_name'][$i]??'','error'=>$files['error'][$i]??UPLOAD_ERR_NO_FILE,'size'=>$files['size'][$i]??0];}else $list=[$files];
        $list=array_values(array_filter($list,static fn(array $file):bool=>(int)($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE));if(count($list)>5)throw new ValidationException(['fotos'=>'Maksimal 5 foto dapat diunggah sekaligus.']);$paths=[];
        try{$uploader=new Uploader();foreach($list as $file)$paths[]=$uploader->image($file,'listings');return$paths;}catch(Throwable $e){foreach($paths as $path){$local=BASE_PATH.'/public'.$path;if(is_file($local))@unlink($local);}throw$e;}
    }

    private function pgTextArray(array $values):string{return'{'.implode(',',array_map(static fn(string $value):string=>'"'.str_replace(['\\','"'],['\\\\','\\"'],$value).'"',$values)).'}';}

    private function saveProducts(\PDO $db,int $umkmId,mixed $existing,mixed $new): void
    {
        if(!is_array($existing)||!is_array($new))throw new ValidationException(['produk'=>'Data produk tidak valid.']);
        foreach($existing as $productId=>$row){
            if(!is_array($row)||!ctype_digit((string)$productId))throw new ValidationException(['produk'=>'Data produk tidak valid.']);
            $check=$db->prepare('SELECT 1 FROM produk WHERE id_produk=:id AND id_umkm=:umkm');$check->execute(['id'=>(int)$productId,'umkm'=>$umkmId]);if(!$check->fetchColumn())throw new ValidationException(['produk'=>'Produk tidak termasuk listing ini.']);
            if(($row['hapus']??'')==='1'){$db->prepare('DELETE FROM produk WHERE id_produk=:id AND id_umkm=:umkm')->execute(['id'=>(int)$productId,'umkm'=>$umkmId]);continue;}
            $name=trim((string)($row['nama']??''));$description=trim((string)($row['deskripsi']??''));$price=$row['harga']??'';
            if($name===''||mb_strlen($name)>150)throw new ValidationException(['produk'=>'Nama produk wajib diisi dan maksimal 150 karakter.']);
            if($price===''||!ctype_digit((string)$price))throw new ValidationException(['produk'=>'Harga produk harus berupa bilangan bulat Rp 0 atau lebih.']);
            if(mb_strlen($description)>1000)throw new ValidationException(['produk'=>'Deskripsi produk maksimal 1.000 karakter.']);
            $db->prepare('UPDATE produk SET nama=:name,deskripsi=:description,harga=:price,tersedia=:available WHERE id_produk=:id AND id_umkm=:umkm')->execute(['name'=>$name,'description'=>$description?:null,'price'=>(int)$price,'available'=>($row['tersedia']??'')==='1'?'true':'false','id'=>(int)$productId,'umkm'=>$umkmId]);
        }
        foreach($new as $row){
            if(!is_array($row))continue;$name=trim((string)($row['nama']??''));if($name==='')continue;$description=trim((string)($row['deskripsi']??''));$price=$row['harga']??'';
            if(mb_strlen($name)>150)throw new ValidationException(['produk_baru'=>'Nama produk maksimal 150 karakter.']);
            if($price===''||!ctype_digit((string)$price))throw new ValidationException(['produk_baru'=>'Harga produk baru harus berupa bilangan bulat Rp 0 atau lebih.']);
            if(mb_strlen($description)>1000)throw new ValidationException(['produk_baru'=>'Deskripsi produk maksimal 1.000 karakter.']);
            $db->prepare('INSERT INTO produk(id_umkm,nama,deskripsi,harga,tersedia) VALUES(:umkm,:name,:description,:price,:available)')->execute(['umkm'=>$umkmId,'name'=>$name,'description'=>$description?:null,'price'=>(int)$price,'available'=>($row['tersedia']??'1')==='1'?'true':'false']);
        }
    }
}
