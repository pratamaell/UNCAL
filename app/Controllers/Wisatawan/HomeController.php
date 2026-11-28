<?php
declare(strict_types=1);
namespace App\Controllers\Wisatawan;
use App\Core\Auth;use App\Core\Controller;use App\Core\Database;use App\Core\Request;use App\Core\Session;use App\Core\Validator;use App\Core\Uploader;use App\Models\Listing;use App\Services\FilterService;use App\Services\KeramaianService;use App\Services\ModerasiService;use App\Services\StatistikService;use App\Services\PreferensiService;use App\Services\RekomendasiService;use App\Services\NotifikasiService;
final class HomeController extends Controller
{
 public function home(Request $r):\App\Core\Response{$model=new Listing();$items=$model->browse();if(Auth::role()==='wisatawan')$items=(new RekomendasiService())->rank($items,(new PreferensiService())->get((int)Auth::id()));return$this->view('home',['items'=>array_slice($items,0,12),'categories'=>$model->categories()]);}
 public function browse(Request $r):\App\Core\Response{$filters=(new FilterService())->normalize($r->query());$model=new Listing();return$this->view('wisatawan/browse',['items'=>$model->browse($filters),'filters'=>$filters,'categories'=>$model->categories()]);}
 public function detail(Request $r,string $type,string $id):\App\Core\Response
 {
  $id=(int)$id;$model=new Listing();$item=$model->find($type,$id);if(!$item)throw new \App\Core\Exceptions\NotFoundException();$source=StatistikService::sourceFromReferrer($r->header('Referer','')??'',$r->header('Host',$_SERVER['HTTP_HOST']??'')??'');(new StatistikService())->record($type,$id,'view',$source);$crowd=(new KeramaianService())->display($item['crowd_status']??null,$item['crowd_updated_at']??null);$alternatives=[];
  if(($crowd['fresh']??false)&&($item['crowd_status']??'')==='padat')$alternatives=(new KeramaianService())->alternatives($type,(int)$item['id_kategori'],$id);
  return$this->view('wisatawan/detail',['item'=>$item,'type'=>$type,'reviews'=>$model->reviews($type,$id),'products'=>$type==='umkm'?$model->products($id):[],'crowd'=>$crowd,'alternatives'=>$alternatives]);
 }
 public function review(Request $r,string $type,string $id):\App\Core\Response
 {
  $d=$r->input();(new Validator($d))->required('rating','Rating')->oneOf('rating',['1','2','3','4','5',1,2,3,4,5],'Rating')->required('komentar','Ulasan')->max('komentar',2000,'Ulasan')->throwIfInvalid();$model=new Listing();if(!$model->find($type,(int)$id))throw new \App\Core\Exceptions\NotFoundException();if($model->hasReview($type,(int)$id,(int)Auth::id())){Session::flash('error','Anda sudah mengulas tempat ini.');return$this->redirect("/tempat/{$type}/{$id}");}$comment=trim((string)$d['komentar']);if($comment==='')throw new \App\Core\Exceptions\ValidationException(['komentar'=>'Ulasan wajib diisi.']);$check=(new ModerasiService())->reviewText($comment);if(!$check['approved']){Session::flash('error','Ulasan mengandung kata yang tidak diizinkan. Silakan perbaiki sebelum mengirim.');return$this->redirect("/tempat/{$type}/{$id}");}$model->addReview($type,(int)$id,(int)Auth::id(),(int)$d['rating'],$comment);Session::flash('success','Ulasan lolos pemeriksaan dan langsung ditayangkan.');return$this->redirect("/tempat/{$type}/{$id}");
 }
 public function myReviews(Request $r):\App\Core\Response
 {
  $q=Database::connection()->prepare("SELECT r.id_ulasan,r.rating,r.komentar,r.status,r.created_at,r.updated_at,'wisata'::text jenis,w.id_wisata target_id,w.nama target_nama FROM ulasan r JOIN tempat_wisata w ON w.id_wisata=r.id_wisata WHERE r.id_user=:user1 UNION ALL SELECT r.id_ulasan,r.rating,r.komentar,r.status,r.created_at,r.updated_at,'umkm'::text,m.id_umkm,m.nama_usaha FROM ulasan r JOIN umkm m ON m.id_umkm=r.id_umkm WHERE r.id_user=:user2 ORDER BY created_at DESC");
  $q->execute(['user1'=>Auth::id(),'user2'=>Auth::id()]);
  return$this->view('wisatawan/my-reviews',['reviews'=>$q->fetchAll()]);
 }
 public function updateMyReview(Request $r,string $reviewId):\App\Core\Response
 {
  $data=$r->input();(new Validator($data))->required('rating','Rating')->oneOf('rating',['1','2','3','4','5',1,2,3,4,5],'Rating')->required('komentar','Ulasan')->max('komentar',2000,'Ulasan')->throwIfInvalid();
  $comment=trim((string)$data['komentar']);if($comment==='')throw new \App\Core\Exceptions\ValidationException(['komentar'=>'Ulasan wajib diisi.']);
  if(!(new ModerasiService())->reviewText($comment)['approved']){Session::flash('error','Ulasan mengandung kata yang tidak diizinkan. Silakan perbaiki sebelum dikirim kembali.');return$this->redirect('/ulasan-saya');}
  $q=Database::connection()->prepare("UPDATE ulasan SET rating=:rating,komentar=:komentar,status='terverifikasi',updated_at=now() WHERE id_ulasan=:id AND id_user=:user");
  $q->execute(['rating'=>(int)$data['rating'],'komentar'=>$comment,'id'=>(int)$reviewId,'user'=>Auth::id()]);
  if($q->rowCount()!==1)throw new \App\Core\Exceptions\NotFoundException('Ulasan tidak ditemukan.');
  Session::flash('success','Ulasan diperbarui, lolos pemeriksaan, dan langsung ditayangkan.');return$this->redirect('/ulasan-saya');
 }
 public function deleteMyReview(Request $r,string $reviewId):\App\Core\Response
 {
  $q=Database::connection()->prepare('DELETE FROM ulasan WHERE id_ulasan=:id AND id_user=:user');$q->execute(['id'=>(int)$reviewId,'user'=>Auth::id()]);
  if($q->rowCount()!==1)throw new \App\Core\Exceptions\NotFoundException('Ulasan tidak ditemukan.');
  Session::flash('success','Ulasan berhasil dihapus.');return$this->redirect('/ulasan-saya');
 }
 public function reportListing(Request $r,string $type,string $id):\App\Core\Response
 {
  $categories=['alamat','jam_operasional','harga','kontak','foto','lainnya'];$category=(string)$r->input('kategori','');$comment=trim((string)$r->input('keterangan',''));
  (new Validator(['kategori'=>$category,'keterangan'=>$comment]))->oneOf('kategori',$categories,'Bagian informasi')->required('keterangan','Keterangan')->min('keterangan',10,'Keterangan')->max('keterangan',1000,'Keterangan')->throwIfInvalid();
  if(!(new Listing())->find($type,(int)$id))throw new \App\Core\Exceptions\NotFoundException();
  $q=Database::connection()->prepare("INSERT INTO laporan_listing(jenis,target_id,pelapor_id,kategori,keterangan) VALUES(:type,:target,:user,:category,:comment) ON CONFLICT(jenis,target_id,pelapor_id,kategori) WHERE status='baru' DO NOTHING RETURNING id_laporan");
  $q->execute(['type'=>$type,'target'=>(int)$id,'user'=>Auth::id(),'category'=>$category,'comment'=>$comment]);
  if(!$q->fetchColumn()){Session::flash('error','Laporan untuk bagian informasi ini sudah menunggu tinjauan.');return$this->redirect("/tempat/{$type}/{$id}");}
  (new NotifikasiService())->sendToRole('admin','event','Laporan informasi listing baru','Ada laporan informasi yang perlu ditinjau di antrean admin.');
  Session::flash('success','Terima kasih. Laporan informasi dikirim untuk ditinjau admin.');return$this->redirect("/tempat/{$type}/{$id}");
 }
 public function favorite(Request $r,string $type,string $id):\App\Core\Response{$d=$r->input();(new Listing())->favorite((int)Auth::id(),$type,(int)$id,($d['action']??'save')==='save');return$this->redirect('/favorit');}
 public function favorites(Request $r):\App\Core\Response{return$this->view('wisatawan/favorites',['items'=>(new Listing())->favorites((int)Auth::id())]);}
 public function routeOpened(Request $r,string $type,string $id):\App\Core\Response{$item=(new Listing())->find($type,(int)$id);if(!$item)throw new \App\Core\Exceptions\NotFoundException();(new StatistikService())->record($type,(int)$id,'rute_dibuka');$lat=$item['latitude']??null;$lng=$item['longitude']??null;$url=$lat&&$lng?'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($lat.','.$lng):'https://www.google.com/maps/search/?api=1&query='.rawurlencode($item['nama'].' '.$item['alamat']);return$this->redirect($url);}
 public function shareOpened(Request $r,string $type,string $id):\App\Core\Response{$item=(new Listing())->find($type,(int)$id);if(!$item)throw new \App\Core\Exceptions\NotFoundException();(new StatistikService())->record($type,(int)$id,'bagikan');$base=(string)($_ENV['APP_URL']??'');if($base===''){$host=$r->header('Host','localhost')??'localhost';$scheme=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http';$base=$scheme.'://'.$host;}$url=rtrim($base,'/').'/tempat/'.$type.'/'.(int)$id;$text=rawurlencode($item['nama'].' — '.$url);return$this->redirect('https://wa.me/?text='.$text);}
 public function onboarding(Request $r):\App\Core\Response{$q=Database::connection()->prepare('SELECT 1 FROM preferensi_user WHERE user_id=:id');$q->execute(['id'=>Auth::id()]);if($q->fetchColumn())return$this->redirect('/');return$this->view('wisatawan/onboarding',['categories'=>(new Listing())->categories()]);}
 public function completeOnboarding(Request $r):\App\Core\Response
 {
  $input=$r->input();$service=new PreferensiService();
  if(isset($input['skip'])){$service->save((int)Auth::id(),[]);return$this->redirect('/');}
  $ranges=['under20'=>[0,20000],'20to50'=>[20000,50000],'over50'=>[50000,null],'any'=>[0,null]];$range=$ranges[(string)($input['budget_range']??'any')]??$ranges['any'];
  $ids=array_values(array_unique(array_filter(array_map('intval',(array)($input['kategori_ids']??[])),static fn(int $id):bool=>$id>0)));$validIds=[];
  if($ids){$q=Database::connection()->prepare('SELECT id_kategori FROM kategori WHERE id_kategori=ANY(CAST(:ids AS int[]))');$q->execute(['ids'=>'{'.implode(',',$ids).'}']);$validIds=array_map('intval',$q->fetchAll(\PDO::FETCH_COLUMN));}
  $service->save((int)Auth::id(),['kategori_ids'=>$validIds,'budget_min'=>$range[0],'budget_max'=>$range[1],'kecamatan'=>mb_substr(trim((string)($input['kecamatan']??'')),0,100)]);
  return$this->redirect('/');
 }
 public function preferences(Request $r):\App\Core\Response{$model=new Listing();return$this->view('wisatawan/preferences',['categories'=>$model->categories(),'preferences'=>(new PreferensiService())->get((int)Auth::id())]);}
 public function profile(Request $r):\App\Core\Response{$q=Database::connection()->prepare('SELECT nama,email,role,email_verified_at,profile_photo_path FROM users WHERE id_user=:id');$q->execute(['id'=>Auth::id()]);$profile=$q->fetch();if(!$profile)throw new \App\Core\Exceptions\NotFoundException();return$this->view('wisatawan/profile',['profile'=>$profile]);}
 public function editProfile(Request $r):\App\Core\Response{$q=Database::connection()->prepare('SELECT nama,email,profile_photo_path FROM users WHERE id_user=:id');$q->execute(['id'=>Auth::id()]);$profile=$q->fetch();if(!$profile)throw new \App\Core\Exceptions\NotFoundException();return$this->view('wisatawan/edit-profile',['profile'=>$profile]);}
 public function updateProfile(Request $r):\App\Core\Response{$d=$r->input();(new Validator($d))->required('nama','Nama')->max('nama',100,'Nama')->throwIfInvalid();$nama=trim((string)$d['nama']);if($nama==='')throw new \App\Core\Exceptions\ValidationException(['nama'=>'Nama wajib diisi.']);$db=Database::connection();$q=$db->prepare('SELECT profile_photo_path FROM users WHERE id_user=:id');$q->execute(['id'=>Auth::id()]);$oldPhoto=$q->fetchColumn()?:null;$newPhoto=null;$file=$r->file('foto');if($file&&($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){try{$newPhoto=(new Uploader())->image($file,'profil');}catch(\RuntimeException $e){Session::flash('error',$e->getMessage());return$this->redirect('/profil/edit');}}$photo=$newPhoto??$oldPhoto;$q=$db->prepare('UPDATE users SET nama=:nama,profile_photo_path=:photo WHERE id_user=:id');$q->execute(['nama'=>$nama,'photo'=>$photo,'id'=>Auth::id()]);Session::put('nama',$nama);if($newPhoto&&is_string($oldPhoto)&&preg_match('~^/uploads/profil/[a-f0-9]{40}\\.(?:jpg|png|webp)$~',$oldPhoto)){$oldPath=BASE_PATH.'/public'.$oldPhoto;if(is_file($oldPath))@unlink($oldPath);}Session::flash('success','Profil berhasil diperbarui.');return$this->redirect('/profil');}
 public function updatePassword(Request $r):\App\Core\Response{$d=$r->input();(new Validator($d))->required('password_saat_ini','Kata sandi saat ini')->required('password_baru','Kata sandi baru')->min('password_baru',8,'Kata sandi baru')->required('password_confirmation','Konfirmasi kata sandi')->throwIfInvalid();if((string)$d['password_baru']!==(string)$d['password_confirmation']){Session::flash('error','Konfirmasi kata sandi baru tidak sama.');return$this->redirect('/profil/edit');}$db=Database::connection();$q=$db->prepare('SELECT password_hash FROM users WHERE id_user=:id');$q->execute(['id'=>Auth::id()]);$hash=$q->fetchColumn();if(!$hash||!password_verify((string)$d['password_saat_ini'],(string)$hash)){Session::flash('error','Kata sandi saat ini tidak cocok.');return$this->redirect('/profil/edit');}$q=$db->prepare('UPDATE users SET password_hash=:hash WHERE id_user=:id');$q->execute(['hash'=>password_hash((string)$d['password_baru'],PASSWORD_DEFAULT),'id'=>Auth::id()]);Session::flash('success','Kata sandi berhasil diganti.');return$this->redirect('/profil/edit');}
 public function savePreferences(Request $r):\App\Core\Response{(new PreferensiService())->save((int)Auth::id(),$r->input());Session::flash('success','Preferensi rekomendasi tersimpan.');return$this->redirect('/preferensi');}
 public function reportReview(Request $r,string $reviewId):\App\Core\Response{$reason=trim((string)$r->input('alasan',''));if($reason==='')throw new \App\Core\Exceptions\ValidationException(['alasan'=>'Alasan laporan wajib diisi.']);$q=Database::connection()->prepare('INSERT INTO laporan_ulasan(id_ulasan,pelapor_id,alasan) VALUES(:review,:user,:reason) ON CONFLICT(id_ulasan,pelapor_id) DO NOTHING');$q->execute(['review'=>(int)$reviewId,'user'=>Auth::id(),'reason'=>$reason]);Session::flash('success','Laporan ulasan terkirim untuk ditinjau.');return$this->redirect('/jelajah');}
 public function notifications(Request $r):\App\Core\Response{$tab=(string)$r->query('tab','');if(!in_array($tab,['','klaim','ulasan','event'],true))$tab='';return$this->view('wisatawan/notifications',['items'=>(new NotifikasiService())->forUser((int)Auth::id(),$tab),'tab'=>$tab]);}
 public function unreadNotificationCount(Request $r):\App\Core\Response{return$this->json(['count'=>(new NotifikasiService())->unreadCount((int)Auth::id())]);}
 public function readNotification(Request $r,string $id):\App\Core\Response{(new NotifikasiService())->markRead((int)Auth::id(),(int)$id);return$this->redirect('/notifikasi');}
}
