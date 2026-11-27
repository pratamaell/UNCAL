<?php
declare(strict_types=1);
namespace App\Controllers\Pengelola;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Services\KeramaianService;
use App\Services\PengelolaListingService;

final class CrowdController extends Controller
{
    public function index(Request $request): \App\Core\Response
    {
        $items=(new PengelolaListingService())->allForUser((int)Auth::id());
        $items=array_values(array_filter($items,static fn(array $item):bool=>$item['jenis']==='wisata'&&$item['status_verifikasi']==='terverifikasi'));
        foreach($items as &$item){$state=(new KeramaianService())->display($item['crowd_status']??null,$item['crowd_updated_at']??null);$item['crowd_label']=$state['label'];$item['crowd_fresh']=$state['fresh'];}unset($item);
        return $this->view('pengelola/keramaian',['items'=>$items]);
    }

    public function update(Request $request,string $type,string $id): \App\Core\Response
    {
        (new PengelolaListingService())->find($type,(int)$id,(int)Auth::id(),Auth::role()==='admin');
        (new KeramaianService())->update($type,(int)$id,(int)Auth::id(),(string)$request->input('status',''),Auth::role()==='admin');
        Session::flash('success','Status keramaian diperbarui. Status ini akan ditampilkan selama 24 jam.');
        return $this->redirect('/pengelola/keramaian');
    }
}
