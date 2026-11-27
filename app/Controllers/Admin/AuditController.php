<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Paginator;
use App\Core\Request;

final class AuditController extends Controller
{
    public function index(Request $request): \App\Core\Response
    {
        $sql='SELECT l.id_log,l.aksi,l.target_jenis,l.target_id,l.target_nama,l.keputusan,l.alasan,l.created_at,a.nama admin_nama FROM admin_activity_log l JOIN admin a ON a.id_admin=l.admin_id ORDER BY l.created_at DESC,l.id_log DESC';
        $page=max(1,(int)$request->query('page',1));$history=Paginator::fromQuery($sql,[],$page,30,Database::connection());
        return $this->view('admin/audit',['items'=>$history->items,'paginator'=>$history]);
    }
}
