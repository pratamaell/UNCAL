<?php
declare(strict_types=1);
namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Exceptions\NotFoundException;
use App\Core\Exceptions\ValidationException;
use App\Core\Request;
use App\Core\Session;
use App\Models\Listing;
use App\Services\AdminAuditService;
use App\Services\NotifikasiService;
use Throwable;

final class AdminController extends Controller
{
    public function index(Request $request): \App\Core\Response
    {
        $db=Database::connection();
        $items=(new Listing())->pending();
        $reviews=$db->query("SELECT r.id_ulasan,r.rating,r.komentar,u.nama,(CASE WHEN r.id_wisata IS NOT NULL THEN 'wisata' ELSE 'umkm' END) jenis,COALESCE(w.nama,m.nama_usaha) target FROM ulasan r JOIN users u USING(id_user) LEFT JOIN tempat_wisata w USING(id_wisata) LEFT JOIN umkm m USING(id_umkm) WHERE r.status='menunggu_review' ORDER BY r.created_at DESC")->fetchAll();
        $accessRequests=$db->query("SELECT c.id_klaim,c.jenis,c.target_id,c.user_id,c.catatan,c.bukti,c.nama_pengelola,c.telepon_aktif,c.created_at,u.nama nama_akun,COALESCE(w.nama,m.nama_usaha) target FROM klaim_listing c JOIN users u ON u.id_user=c.user_id LEFT JOIN tempat_wisata w ON c.jenis='wisata' AND w.id_wisata=c.target_id LEFT JOIN umkm m ON c.jenis='umkm' AND m.id_umkm=c.target_id WHERE c.status='pending' ORDER BY c.created_at")->fetchAll();
        $revisions=$db->query("SELECT r.id_revisi,r.jenis,r.target_id,r.perubahan,u.nama pengaju,COALESCE(w.nama,m.nama_usaha) target FROM listing_revisi r JOIN users u ON u.id_user=r.user_id LEFT JOIN tempat_wisata w ON r.jenis='wisata' AND w.id_wisata=r.target_id LEFT JOIN umkm m ON r.jenis='umkm' AND m.id_umkm=r.target_id WHERE r.status='pending' ORDER BY r.created_at")->fetchAll();
        $reports=$db->query("SELECT l.id_laporan,l.id_ulasan,l.alasan,u.nama pelapor,r.rating,r.komentar,COALESCE(w.nama,m.nama_usaha) target FROM laporan_ulasan l JOIN users u ON u.id_user=l.pelapor_id JOIN ulasan r ON r.id_ulasan=l.id_ulasan LEFT JOIN tempat_wisata w ON w.id_wisata=r.id_wisata LEFT JOIN umkm m ON m.id_umkm=r.id_umkm WHERE l.status='baru' ORDER BY l.created_at")->fetchAll();
        $listingReports=$db->query("SELECT l.id_laporan,l.jenis,l.target_id,l.kategori,l.keterangan,l.created_at,u.nama pelapor,COALESCE(w.nama,m.nama_usaha,'Listing tidak tersedia') target,COALESCE(w.owner_user_id,m.owner_user_id) owner_user_id FROM laporan_listing l JOIN users u ON u.id_user=l.pelapor_id LEFT JOIN tempat_wisata w ON l.jenis='wisata' AND w.id_wisata=l.target_id LEFT JOIN umkm m ON l.jenis='umkm' AND m.id_umkm=l.target_id WHERE l.status='baru' ORDER BY l.created_at")->fetchAll();
        $stats=[
            'wisata'=>(int)$db->query("SELECT count(*) FROM tempat_wisata WHERE status_verifikasi='terverifikasi' AND archived_at IS NULL")->fetchColumn(),
            'umkm'=>(int)$db->query("SELECT count(*) FROM umkm WHERE status_verifikasi='terverifikasi' AND archived_at IS NULL")->fetchColumn(),
            'pengguna'=>(int)$db->query("SELECT count(*) FROM users WHERE role IN ('wisatawan','pengelola')")->fetchColumn(),
            'antrean'=>count($items)+count($reviews)+count($accessRequests)+count($revisions)+count($reports)+count($listingReports),
        ];
        return $this->view('admin/index',['items'=>$items,'reviews'=>$reviews,'accessRequests'=>$accessRequests,'revisions'=>$revisions,'reports'=>$reports,'listingReports'=>$listingReports,'stats'=>$stats]);
    }

    public function liveStats(Request $request): \App\Core\Response
    {
        $db=Database::connection();
        $counts=$db->query("SELECT
            (SELECT count(*) FROM tempat_wisata WHERE status_verifikasi='terverifikasi' AND archived_at IS NULL) AS wisata,
            (SELECT count(*) FROM umkm WHERE status_verifikasi='terverifikasi' AND archived_at IS NULL) AS umkm,
            (SELECT count(*) FROM users WHERE role IN ('wisatawan','pengelola')) AS pengguna,
            ((SELECT count(*) FROM tempat_wisata WHERE status_verifikasi='pending')+(SELECT count(*) FROM umkm WHERE status_verifikasi='pending')) AS listing_pending,
            (SELECT count(*) FROM ulasan WHERE status='menunggu_review') AS reviews_pending,
            (SELECT count(*) FROM klaim_listing WHERE status='pending') AS access_pending,
            (SELECT count(*) FROM listing_revisi WHERE status='pending') AS revisions_pending,
            (SELECT count(*) FROM laporan_ulasan WHERE status='baru') AS review_reports_pending,
            (SELECT count(*) FROM laporan_listing WHERE status='baru') AS listing_reports_pending")->fetch();
        $counts=array_map('intval',$counts);
        $counts['reports_pending']=$counts['review_reports_pending']+$counts['listing_reports_pending'];
        $counts['antrean']=$counts['listing_pending']+$counts['reviews_pending']+$counts['access_pending']+$counts['revisions_pending']+$counts['reports_pending'];
        return $this->json(['stats'=>['wisata'=>$counts['wisata'],'umkm'=>$counts['umkm'],'pengguna'=>$counts['pengguna'],'antrean'=>$counts['antrean']],'queues'=>['listing_pending'=>$counts['listing_pending'],'reviews_pending'=>$counts['reviews_pending'],'access_pending'=>$counts['access_pending'],'revisions_pending'=>$counts['revisions_pending'],'reports_pending'=>$counts['reports_pending'],'review_reports_pending'=>$counts['review_reports_pending'],'listing_reports_pending'=>$counts['listing_reports_pending']]]);
    }

    public function blocklist(Request $request): \App\Core\Response
    {
        $items=Database::connection()->query('SELECT id_keyword,kata,aktif FROM blocklist_keyword ORDER BY aktif DESC,kata')->fetchAll();
        return $this->view('admin/blocklist',['items'=>$items]);
    }

    public function addBlocklist(Request $request): \App\Core\Response
    {
        $word=mb_strtolower(trim((string)$request->input('kata','')));
        (new \App\Core\Validator(['kata'=>$word]))->required('kata','Kata')->min('kata',2,'Kata')->max('kata',120,'Kata')->throwIfInvalid();
        $db=Database::connection();$db->beginTransaction();try{$q=$db->prepare('INSERT INTO blocklist_keyword(kata,aktif) VALUES(:kata,true) ON CONFLICT(kata) DO UPDATE SET aktif=true RETURNING id_keyword');$q->execute(['kata'=>$word]);$id=(int)$q->fetchColumn();(new AdminAuditService())->record($db,(int)Auth::id(),'blocklist_ditambahkan','blocklist_keyword',$id,$word,'ditambahkan',null);$db->commit();}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}Session::flash('success','Kata berhasil ditambahkan ke daftar moderasi.');
        return $this->redirect('/admin/blocklist');
    }

    public function toggleBlocklist(Request $request,string $id): \App\Core\Response
    {
        $db=Database::connection();$db->beginTransaction();try{$q=$db->prepare('SELECT kata,aktif FROM blocklist_keyword WHERE id_keyword=:id FOR UPDATE');$q->execute(['id'=>(int)$id]);$keyword=$q->fetch();if(!$keyword)throw new NotFoundException('Kata tidak ditemukan.');$active=!\App\Core\View::toBool($keyword['aktif']);$update=$db->prepare('UPDATE blocklist_keyword SET aktif=:active WHERE id_keyword=:id');$update->bindValue(':active',$active?'true':'false',\PDO::PARAM_STR);$update->bindValue(':id',(int)$id,\PDO::PARAM_INT);$update->execute();(new AdminAuditService())->record($db,(int)Auth::id(),'blocklist_diubah','blocklist_keyword',(int)$id,(string)$keyword['kata'],$active?'aktif':'nonaktif',null);$db->commit();}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        Session::flash('success','Status kata moderasi diperbarui.');return $this->redirect('/admin/blocklist');
    }

    public function deleteBlocklist(Request $request,string $id): \App\Core\Response
    {
        $db=Database::connection();$db->beginTransaction();
        try{
            $q=$db->prepare('SELECT kata FROM blocklist_keyword WHERE id_keyword=:id FOR UPDATE');
            $q->execute(['id'=>(int)$id]);$keyword=$q->fetch();
            if(!$keyword)throw new NotFoundException('Kata tidak ditemukan.');
            $db->prepare('DELETE FROM blocklist_keyword WHERE id_keyword=:id')->execute(['id'=>(int)$id]);
            (new AdminAuditService())->record($db,(int)Auth::id(),'blocklist_dihapus','blocklist_keyword',(int)$id,(string)$keyword['kata'],'dihapus',null);
            $db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        Session::flash('success','Kata berhasil dihapus dari daftar moderasi.');
        return $this->redirect('/admin/blocklist');
    }

    public function verify(Request $request,string $type,string $id): \App\Core\Response
    {
        $status=$request->input('status');
        if(!in_array($status,['terverifikasi','ditolak'],true))throw new ValidationException(['status'=>'Status verifikasi tidak valid.']);
        $reason=$status==='ditolak'?$this->requiredReason($request):$this->optionalReason($request);$db=Database::connection();$db->beginTransaction();
        try{$table=$type==='wisata'?'tempat_wisata':($type==='umkm'?'umkm':null);$pk=$type==='wisata'?'id_wisata':'id_umkm';$nameColumn=$type==='wisata'?'nama':'nama_usaha';if(!$table)throw new NotFoundException();$q=$db->prepare("SELECT {$nameColumn} target_nama,owner_user_id,latitude,longitude FROM {$table} WHERE {$pk}=:id AND status_verifikasi='pending' AND archived_at IS NULL FOR UPDATE");$q->execute(['id'=>(int)$id]);$listing=$q->fetch();if(!$listing)throw new NotFoundException('Listing tidak ditemukan, sudah ditinjau, atau sudah diarsipkan.');if($status==='terverifikasi'){$photo=$db->prepare('SELECT 1 FROM listing_foto WHERE jenis=:type AND target_id=:id LIMIT 1');$photo->execute(['type'=>$type,'id'=>(int)$id]);if($listing['latitude']===null||$listing['longitude']===null||!$photo->fetchColumn())throw new ValidationException(['listing'=>'Listing belum dapat diterbitkan. Pastikan koordinat latitude/longitude dan minimal satu foto sudah tersedia.']);}$adminId=$this->adminId();(new Listing())->verify($type,(int)$id,$adminId,$status);(new AdminAuditService())->record($db,(int)Auth::id(),'listing',$type,(int)$id,(string)$listing['target_nama'],$status,$reason);$db->commit();}
        catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        if($listing['owner_user_id'])(new NotifikasiService())->send((int)$listing['owner_user_id'],'klaim',$status==='terverifikasi'?'Listing diterbitkan':'Listing ditolak',$status==='terverifikasi'?'Listing Anda telah tampil di UNCAL.':'Listing Anda belum dapat diterbitkan. Alasan: '.$reason);
        Session::flash('success',$status==='terverifikasi'?'Listing diterbitkan.':'Listing ditolak.');return $this->redirect('/admin');
    }

    public function review(Request $request,string $id): \App\Core\Response
    {
        $status=$request->input('status');if(!in_array($status,['terverifikasi','ditolak'],true))throw new ValidationException(['status'=>'Status ulasan tidak valid.']);$reason=$status==='ditolak'?$this->requiredReason($request):$this->optionalReason($request);
        $db=Database::connection();$db->beginTransaction();try{$q=$db->prepare("SELECT r.id_user,COALESCE(w.nama,m.nama_usaha,'Listing') target FROM ulasan r LEFT JOIN tempat_wisata w USING(id_wisata) LEFT JOIN umkm m USING(id_umkm) WHERE r.id_ulasan=:id AND r.status='menunggu_review' FOR UPDATE OF r");$q->execute(['id'=>(int)$id]);$review=$q->fetch();if(!$review)throw new NotFoundException('Ulasan tidak ditemukan atau sudah ditinjau.');$q=$db->prepare('UPDATE ulasan SET status=:status,updated_at=now() WHERE id_ulasan=:id');$q->execute(['status'=>$status,'id'=>(int)$id]);(new AdminAuditService())->record($db,(int)Auth::id(),'ulasan','ulasan',(int)$id,(string)$review['target'],$status,$reason);$db->commit();}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        (new NotifikasiService())->send((int)$review['id_user'],'ulasan','Ulasan ditinjau',$status==='terverifikasi'?'Ulasan Anda telah diterbitkan.':'Ulasan Anda tidak diterbitkan. Alasan: '.$reason);
        Session::flash('success','Moderasi ulasan diperbarui.');return $this->redirect('/admin');
    }

    public function listingAccess(Request $request,string $requestId):\App\Core\Response
    {
        $decision=$request->input('status');if(!in_array($decision,['approved','rejected'],true))throw new ValidationException(['status'=>'Keputusan akses tidak valid.']);$reason=$decision==='rejected'?$this->requiredReason($request):$this->optionalReason($request);
        $db=Database::connection();$db->beginTransaction();
        try{
            $q=$db->prepare("SELECT c.jenis,c.target_id,c.user_id,c.nama_pengelola,c.telepon_aktif,COALESCE(w.nama,m.nama_usaha,'Listing') target_nama FROM klaim_listing c LEFT JOIN tempat_wisata w ON c.jenis='wisata' AND w.id_wisata=c.target_id LEFT JOIN umkm m ON c.jenis='umkm' AND m.id_umkm=c.target_id WHERE c.id_klaim=:id AND c.status='pending' FOR UPDATE OF c");$q->execute(['id'=>(int)$requestId]);$requestRow=$q->fetch();
            if(!$requestRow)throw new NotFoundException('Permintaan akses tidak ditemukan.');
            if($decision==='approved'){
                $table=$requestRow['jenis']==='wisata'?'tempat_wisata':'umkm';$pk=$requestRow['jenis']==='wisata'?'id_wisata':'id_umkm';
                $q=$db->prepare("UPDATE {$table} SET owner_user_id=:user WHERE {$pk}=:target AND owner_user_id IS NULL AND status_verifikasi='terverifikasi'");$q->execute(['user'=>$requestRow['user_id'],'target'=>$requestRow['target_id']]);
                if($q->rowCount()!==1)throw new ValidationException(['listing'=>'Listing sudah terhubung ke akun lain atau belum terverifikasi.']);
                $q=$db->prepare('INSERT INTO pengelola(user_id,nama_usaha,telepon) VALUES(:user,:name,:phone) ON CONFLICT(user_id) DO UPDATE SET nama_usaha=EXCLUDED.nama_usaha,telepon=EXCLUDED.telepon');$q->execute(['user'=>$requestRow['user_id'],'name'=>$requestRow['nama_pengelola'],'phone'=>$requestRow['telepon_aktif']]);
            }
            $q=$db->prepare('UPDATE klaim_listing SET status=:status WHERE id_klaim=:id');$q->execute(['status'=>$decision,'id'=>(int)$requestId]);(new AdminAuditService())->record($db,(int)Auth::id(),'akses_listing','akses_listing',(int)$requestId,(string)$requestRow['target_nama'],$decision,$reason);$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw$e;}
        (new NotifikasiService())->send((int)$requestRow['user_id'],'event','Permintaan akses listing diperiksa',$decision==='approved'?'Admin menyetujui akses pengelolaan. Listing sekarang terhubung ke akun Anda.':'Admin belum menyetujui permintaan akses listing. Alasan: '.$reason);
        Session::flash('success',$decision==='approved'?'Akses pengelolaan diberikan.':'Permintaan akses ditolak.');return$this->redirect('/admin');
    }

    public function revision(Request $request,string $revisionId): \App\Core\Response
    {
        $decision=$request->input('status');if(!in_array($decision,['approved','rejected'],true))throw new ValidationException(['status'=>'Keputusan revisi tidak valid.']);$reason=$decision==='rejected'?$this->requiredReason($request):$this->optionalReason($request);
        $db=Database::connection();$db->beginTransaction();
        try{
            $q=$db->prepare("SELECT r.jenis,r.target_id,r.user_id,r.perubahan,COALESCE(w.nama,m.nama_usaha,'Listing') target_nama FROM listing_revisi r LEFT JOIN tempat_wisata w ON r.jenis='wisata' AND w.id_wisata=r.target_id LEFT JOIN umkm m ON r.jenis='umkm' AND m.id_umkm=r.target_id WHERE r.id_revisi=:id AND r.status='pending' FOR UPDATE OF r");$q->execute(['id'=>(int)$revisionId]);$revision=$q->fetch();
            if(!$revision)throw new NotFoundException('Revisi tidak ditemukan.');
            if($decision==='approved'){
                $changes=is_array($revision['perubahan'])?$revision['perubahan']:json_decode((string)$revision['perubahan'],true,512,JSON_THROW_ON_ERROR);
                $allowed=['nama','alamat','kecamatan','latitude','longitude','id_kategori'];$set=[];$params=['target'=>(int)$revision['target_id']];
                $table=$revision['jenis']==='wisata'?'tempat_wisata':'umkm';$pk=$revision['jenis']==='wisata'?'id_wisata':'id_umkm';
                foreach($allowed as $field)if(array_key_exists($field,$changes)){
                    $column=$field==='nama'&&$revision['jenis']==='umkm'?'nama_usaha':$field;
                    $set[]=$column.'=:'.$field;
                    $params[$field]=$field==='id_kategori'?(int)$changes[$field]:($field==='latitude'||$field==='longitude'?($changes[$field]===null?null:(float)$changes[$field]):trim((string)$changes[$field]));
                }
                if($set){$apply=$db->prepare('UPDATE '.$table.' SET '.implode(',',$set).' WHERE '.$pk.'=:target');$apply->execute($params);}
            }
            $q=$db->prepare('UPDATE listing_revisi SET status=:status,reviewer_id=:admin,reviewed_at=now() WHERE id_revisi=:id');
            $q->execute(['status'=>$decision,'admin'=>$this->adminId(),'id'=>(int)$revisionId]);(new AdminAuditService())->record($db,(int)Auth::id(),'revisi_listing','revisi_listing',(int)$revisionId,(string)$revision['target_nama'],$decision,$reason);$db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        (new NotifikasiService())->send((int)$revision['user_id'],'klaim','Revisi listing ditinjau',$decision==='approved'?'Perubahan identitas listing diterapkan.':'Perubahan identitas listing ditolak. Alasan: '.$reason);
        Session::flash('success','Keputusan revisi disimpan.');return $this->redirect('/admin');
    }

    private function adminId(): int
    {
        $q=Database::connection()->prepare('INSERT INTO admin(nama,email) SELECT nama,email FROM users WHERE id_user=:id ON CONFLICT(email) DO UPDATE SET nama=EXCLUDED.nama RETURNING id_admin');
        $q->execute(['id'=>Auth::id()]);return (int)$q->fetchColumn();
    }

    public function report(Request $request,string $reportId): \App\Core\Response
    {
        $decision=$request->input('status');if(!in_array($decision,['hide','dismiss'],true))throw new ValidationException(['status'=>'Keputusan laporan tidak valid.']);$reason=$this->requiredReason($request);
        $db=Database::connection();$db->beginTransaction();
        try{$q=$db->prepare("SELECT l.id_ulasan,COALESCE(w.nama,m.nama_usaha,'Listing') target_nama FROM laporan_ulasan l JOIN ulasan r ON r.id_ulasan=l.id_ulasan LEFT JOIN tempat_wisata w ON w.id_wisata=r.id_wisata LEFT JOIN umkm m ON m.id_umkm=r.id_umkm WHERE l.id_laporan=:id AND l.status='baru' FOR UPDATE OF l");$q->execute(['id'=>(int)$reportId]);$reportRow=$q->fetch();if(!$reportRow)throw new NotFoundException('Laporan tidak ditemukan atau sudah ditinjau.');if($decision==='hide')$db->prepare("UPDATE ulasan SET status='disembunyikan',updated_at=now() WHERE id_ulasan=:id")->execute(['id'=>$reportRow['id_ulasan']]);$db->prepare('UPDATE laporan_ulasan SET status=:status WHERE id_laporan=:id')->execute(['status'=>$decision==='hide'?'ditindaklanjuti':'ditolak','id'=>(int)$reportId]);(new AdminAuditService())->record($db,(int)Auth::id(),'laporan_ulasan','laporan_ulasan',(int)$reportId,(string)$reportRow['target_nama'],$decision,$reason);$db->commit();}
        catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
        Session::flash('success','Laporan ulasan ditinjau.');return $this->redirect('/admin');
    }

    public function listingReport(Request $request,string $reportId): \App\Core\Response
    {
        $decision=(string)$request->input('status','');
        if(!in_array($decision,['diteruskan','ditolak'],true))throw new ValidationException(['status'=>'Keputusan laporan listing tidak valid.']);
        $reason=$decision==='ditolak'?$this->requiredReason($request):$this->optionalReason($request);
        $db=Database::connection();$db->beginTransaction();
        try{
            $q=$db->prepare("SELECT l.jenis,l.target_id,l.pelapor_id,l.kategori,l.keterangan,COALESCE(w.nama,m.nama_usaha,'Listing tidak tersedia') target_nama,COALESCE(w.owner_user_id,m.owner_user_id) owner_user_id FROM laporan_listing l LEFT JOIN tempat_wisata w ON l.jenis='wisata' AND w.id_wisata=l.target_id LEFT JOIN umkm m ON l.jenis='umkm' AND m.id_umkm=l.target_id WHERE l.id_laporan=:id AND l.status='baru' FOR UPDATE OF l");
            $q->execute(['id'=>(int)$reportId]);$reportRow=$q->fetch();
            if(!$reportRow)throw new NotFoundException('Laporan tidak ditemukan atau sudah ditinjau.');
            $q=$db->prepare('UPDATE laporan_listing SET status=:status,admin_id=:admin,alasan_admin=:reason,reviewed_at=now() WHERE id_laporan=:id');
            $q->execute(['status'=>$decision,'admin'=>$this->adminId(),'reason'=>$reason,'id'=>(int)$reportId]);
            (new AdminAuditService())->record($db,(int)Auth::id(),'laporan_listing','laporan_listing',(int)$reportId,(string)$reportRow['target_nama'],$decision,$reason);
            $db->commit();
        }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}

        $categoryLabels=['alamat'=>'alamat/lokasi','jam_operasional'=>'jam operasional','harga'=>'harga','kontak'=>'kontak','foto'=>'foto','lainnya'=>'informasi lainnya'];
        if($decision==='diteruskan'&&!empty($reportRow['owner_user_id'])){
            (new NotifikasiService())->send((int)$reportRow['owner_user_id'],'event','Mohon periksa informasi listing','Wisatawan melaporkan informasi '.($categoryLabels[$reportRow['kategori']]??'listing').' untuk '.$reportRow['target_nama'].'. Periksa listing dan ajukan revisi jika memang perlu diperbarui.');
        }
        $reporterMessage=$decision==='diteruskan'?'Laporan informasi untuk '.$reportRow['target_nama'].' sudah ditinjau dan diteruskan untuk pemeriksaan. Listing tidak diubah otomatis.':'Laporan informasi untuk '.$reportRow['target_nama'].' sudah ditinjau dan tidak diteruskan.';
        (new NotifikasiService())->send((int)$reportRow['pelapor_id'],'event','Laporan informasi listing ditinjau',$reporterMessage);
        Session::flash('success',$decision==='diteruskan'?'Laporan diteruskan untuk pemeriksaan pengelola.':'Laporan informasi ditolak.');
        return $this->redirect('/admin');
    }

    private function requiredReason(Request $request):string
    {$reason=$this->optionalReason($request);if($reason===null||mb_strlen($reason)<5)throw new ValidationException(['alasan'=>'Alasan wajib diisi minimal 5 karakter.']);return $reason;}

    private function optionalReason(Request $request):?string
    {$reason=trim((string)$request->input('alasan',''));if(mb_strlen($reason)>500)throw new ValidationException(['alasan'=>'Alasan maksimal 500 karakter.']);return $reason===''?null:$reason;}
}
