<?php
declare(strict_types=1);
namespace App\Controllers\Pengelola;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Services\PengelolaListingService;
use App\Services\StatistikService;

final class StatistikController extends Controller
{
    public function detail(Request $request,string $type,string $id): \App\Core\Response
    {
        $item=(new PengelolaListingService())->find($type,(int)$id,(int)Auth::id(),Auth::role()==='admin');
        $period=(string)$request->query('periode','7hari');
        $stats=(new StatistikService())->detail($type,(int)$id,$period);
        $labels=['7hari'=>'7 hari','30hari'=>'30 hari','6bulan'=>'6 bulan','semua'=>'Semua'];
        $title=$item['nama_listing'];
        return $this->view('pengelola/statistik',['item'=>$item,'type'=>$type,'stats'=>$stats,'periodLabels'=>$labels,'title'=>'Statistik · '.$title]);
    }
}
