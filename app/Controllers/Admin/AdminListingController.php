<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Paginator;
use App\Core\Request;

final class AdminListingController extends Controller
{
    public function index(Request $request): \App\Core\Response
    {
        $q=trim((string)$request->query('q',''));
        $status=(string)$request->query('status','');
        if(!in_array($status,['','pending','terverifikasi','ditolak'],true))$status='';
        $sql="SELECT 'wisata'::text jenis,w.id_wisata id,w.nama,k.nama_kategori,w.status_verifikasi status,w.kecamatan,w.dilihat_count FROM tempat_wisata w JOIN kategori k USING(id_kategori) WHERE (:s1='' OR w.status_verifikasi::text=:s2) AND (:q1='' OR w.nama ILIKE :q2)
            UNION ALL SELECT 'umkm',m.id_umkm,m.nama_usaha,k.nama_kategori,m.status_verifikasi,m.kecamatan,m.dilihat_count FROM umkm m JOIN kategori k USING(id_kategori) WHERE (:s3='' OR m.status_verifikasi::text=:s4) AND (:q3='' OR m.nama_usaha ILIKE :q4)";
        $params=['s1'=>$status,'s2'=>$status,'q1'=>$q,'q2'=>'%'.$q.'%','s3'=>$status,'s4'=>$status,'q3'=>$q,'q4'=>'%'.$q.'%'];
        $page=max(1,(int)$request->query('page',1));
        $listingPage=Paginator::fromQuery($sql,$params,$page,20,Database::connection());
        return $this->view('admin/listings',['items'=>$listingPage->items,'paginator'=>$listingPage,'q'=>$q,'status'=>$status]);
    }
}
