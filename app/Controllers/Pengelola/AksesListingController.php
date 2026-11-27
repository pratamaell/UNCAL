<?php
declare(strict_types=1);
namespace App\Controllers\Pengelola;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Core\Uploader;
use App\Services\AksesListingService;
use Throwable;

final class AksesListingController extends Controller
{
    public function index(Request $request):\App\Core\Response
    {
        $choice=(string)$request->query('listing','');$type=(string)$request->query('jenis','');$id=(int)$request->query('listing_id',$request->query('id',0));if($choice!==''&&preg_match('/^(wisata|umkm):(\d+)$/',$choice,$match)){$type=$match[1];$id=(int)$match[2];}$step=(int)$request->query('step',($id>0?2:1));$search=trim((string)$request->query('q',''));$service=new AksesListingService();$listings=$service->availableListings($search);$selected=null;
        if($step===2&&in_array($type,['wisata','umkm'],true)&&$id>0){foreach($service->availableListings() as $listing)if($listing['jenis']===$type&&(int)$listing['id']===$id){$selected=$listing;break;}}
        if(!$selected)$step=1;
        return$this->view('pengelola/akses-listing',['requests'=>$service->forUser((int)Auth::id()),'listings'=>$listings,'selected'=>$selected,'step'=>$step,'search'=>$search,'statusLabel'=>AksesListingService::statusLabel(...)]);
    }

    public function submit(Request $request):\App\Core\Response
    {
        if($request->input('konfirmasi')!=='1')throw new \App\Core\Exceptions\ValidationException(['konfirmasi'=>'Konfirmasi bahwa Anda mengelola listing ini sebelum mengirim permintaan.']);
        $type=(string)$request->input('jenis','');$id=(int)$request->input('listing_id',0);
        if(!in_array($type,['wisata','umkm'],true)||$id<1)throw new \App\Core\Exceptions\ValidationException(['listing'=>'Pilih listing publik yang valid.']);
        $path=(new Uploader())->privateEvidence($request->file('bukti'));
        try{(new AksesListingService())->submit((int)Auth::id(),$type,$id,$path,(string)$request->input('nama_pengelola',''),(string)$request->input('telepon_aktif',''),(string)$request->input('catatan',''));}
        catch(Throwable $e){if(preg_match('~^private://akses-listing/([a-f0-9]{40}\.(?:jpg|png|webp|pdf))$~',$path,$match)){$local=BASE_PATH.'/storage/private/akses-listing/'.$match[1];if(is_file($local))@unlink($local);}throw$e;}
        Session::flash('success','Permintaan akses pengelolaan terkirim. Listing belum ditautkan sampai admin menyelesaikan verifikasi.');
        return$this->redirect('/pengelola/akses-listing');
    }
}
