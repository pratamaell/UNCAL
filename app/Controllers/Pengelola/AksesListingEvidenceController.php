<?php
declare(strict_types=1);
namespace App\Controllers\Pengelola;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Exceptions\NotFoundException;
use App\Core\Request;
use App\Core\Response;

final class AksesListingEvidenceController extends Controller
{
    public function show(Request $request,string $requestId):Response
    {
        $q=Database::connection()->prepare('SELECT user_id,bukti FROM klaim_listing WHERE id_klaim=:id');$q->execute(['id'=>(int)$requestId]);$row=$q->fetch();
        if(!$row||(Auth::role()!=='admin'&&(int)$row['user_id']!==(int)Auth::id()))throw new NotFoundException('Bukti tidak ditemukan.');
        if(!preg_match('~^private://akses-listing/([a-f0-9]{40}\.(?:jpg|png|webp|pdf))$~',(string)$row['bukti'],$match))throw new NotFoundException('Bukti tidak ditemukan.');
        $path=BASE_PATH.'/storage/private/akses-listing/'.$match[1];if(!is_file($path))throw new NotFoundException('Berkas bukti tidak ditemukan.');
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($path)?:'application/octet-stream';
        return new Response((string)file_get_contents($path),200,['Content-Type'=>$mime,'Content-Disposition'=>'inline; filename="bukti-akses-listing"','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
}
