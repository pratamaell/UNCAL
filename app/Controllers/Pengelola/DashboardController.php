<?php
declare(strict_types=1);
namespace App\Controllers\Pengelola;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Services\KeramaianService;
use App\Services\PengelolaListingService;
use App\Services\StatistikService;

final class DashboardController extends Controller
{
    public function index(Request $request): \App\Core\Response
    {
        $listingService=new PengelolaListingService();
        $items=$listingService->allForUser((int)Auth::id());
        $selected=null;$stats=null;$crowd=null;
        if($items){
            $wantedType=(string)$request->query('jenis','');$wantedId=(int)$request->query('id',0);
            foreach($items as $item)if($item['jenis']===$wantedType&&(int)$item['id']===$wantedId){$selected=$item;break;}
            if(!$selected)$selected=$items[0];
            $row=$listingService->find($selected['jenis'],(int)$selected['id'],(int)Auth::id());
            $stats=(new StatistikService())->dashboard($selected['jenis'],(int)$selected['id']);
            $crowd=(new KeramaianService())->display($row['crowd_status']??null,$row['crowd_updated_at']??null);
            $selected['nama']=$row['nama_listing'];
        }
        return $this->view('pengelola/dashboard',['items'=>$items,'selected'=>$selected,'stats'=>$stats,'crowd'=>$crowd]);
    }
}
