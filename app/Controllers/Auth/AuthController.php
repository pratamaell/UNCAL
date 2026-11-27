<?php
declare(strict_types=1);
namespace App\Controllers\Auth;
use App\Core\Auth;use App\Core\Controller;use App\Core\Database;use App\Core\Request;use App\Core\Session;use App\Core\Validator;use App\Services\MailerFactory;use App\Services\TokenService;
final class AuthController extends Controller
{
 public function loginForm(Request $r):\App\Core\Response{return$this->view('auth/login');}
 public function registerForm(Request $r):\App\Core\Response{return$this->view('auth/register');}
 public function googleStart(Request $r):\App\Core\Response
 {
  $clientId=trim((string)($_ENV['GOOGLE_CLIENT_ID']??''));$clientSecret=trim((string)($_ENV['GOOGLE_CLIENT_SECRET']??''));
  if($clientId===''||$clientSecret===''){Session::flash('error','Masuk dengan Google belum aktif. Lengkapi konfigurasi OAuth Google di file .env terlebih dahulu.');return$this->redirect($r->query('flow')==='register'?'/daftar':'/masuk');}
  $flow=$r->query('flow')==='register'?'register':'login';$role=$flow==='register'&&$r->query('role')==='pengelola'?'pengelola':'wisatawan';
  $state=bin2hex(random_bytes(32));Session::put('google_oauth_state',$state);Session::put('google_oauth_flow',$flow);Session::put('google_oauth_role',$role);
  $redirectUri=$this->googleRedirectUri();$query=http_build_query(['client_id'=>$clientId,'redirect_uri'=>$redirectUri,'response_type'=>'code','scope'=>'openid email profile','state'=>$state,'prompt'=>'select_account']);
  return$this->redirect('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
 }
 public function googleCallback(Request $r):\App\Core\Response
 {
  $expected=(string)Session::get('google_oauth_state','');$flow=Session::get('google_oauth_flow')==='register'?'register':'login';$role=Session::get('google_oauth_role')==='pengelola'?'pengelola':'wisatawan';
  Session::forget('google_oauth_state');Session::forget('google_oauth_flow');Session::forget('google_oauth_role');$returnTo=$flow==='register'?'/daftar':'/masuk';$state=(string)$r->query('state','');
  if($expected===''||$state===''||!hash_equals($expected,$state)){Session::flash('error','Sesi Google tidak valid atau sudah berakhir. Silakan coba lagi.');return$this->redirect($returnTo);}
  if($r->query('error')){Session::flash('error','Proses masuk dengan Google dibatalkan.');return$this->redirect($returnTo);}
  $code=trim((string)$r->query('code',''));if($code===''){Session::flash('error','Google tidak mengirim kode masuk. Silakan coba lagi.');return$this->redirect($returnTo);}
  try{
   $token=$this->googleRequest('https://oauth2.googleapis.com/token',['code'=>$code,'client_id'=>trim((string)($_ENV['GOOGLE_CLIENT_ID']??'')),'client_secret'=>trim((string)($_ENV['GOOGLE_CLIENT_SECRET']??'')),'redirect_uri'=>$this->googleRedirectUri(),'grant_type'=>'authorization_code']);
   $accessToken=(string)($token['access_token']??'');if($accessToken==='')throw new \RuntimeException('Google did not return an access token.');
   $identity=$this->googleRequest('https://openidconnect.googleapis.com/v1/userinfo',[],['Authorization: Bearer '.$accessToken]);
   $email=mb_strtolower(trim((string)($identity['email']??'')));$name=trim((string)($identity['name']??''));
   if($email===''||($identity['email_verified']??false)!==true)throw new \RuntimeException('Google email is missing or not verified.');
   $db=Database::connection();$q=$db->prepare('SELECT id_user,nama,email,role,status FROM users WHERE lower(email)=:email LIMIT 1');$q->execute(['email'=>$email]);$user=$q->fetch();
   if($user&&$user['status']!=='aktif'){Session::flash('error','Akun ini sedang tidak aktif. Hubungi admin UNCAL.');return$this->redirect($returnTo);}
   if(!$user){
    if($name==='')$name=explode('@',$email)[0];$db->beginTransaction();
    try{$q=$db->prepare('INSERT INTO users(nama,email,role,email_verified_at) VALUES(:nama,:email,:role,now()) RETURNING id_user');$q->execute(['nama'=>mb_substr($name,0,100),'email'=>$email,'role'=>$role]);$id=(int)$q->fetchColumn();$db->prepare('INSERT INTO '.($role==='pengelola'?'pengelola':'wisatawan').'(user_id) VALUES(:id)')->execute(['id'=>$id]);$db->commit();$user=['id_user'=>$id,'nama'=>mb_substr($name,0,100),'email'=>$email,'role'=>$role,'status'=>'aktif'];}
    catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw$e;}
   }
   return$this->finishLogin($user);
  }catch(\Throwable $e){error_log('Google OAuth failed: '.$e->getMessage());Session::flash('error','Tidak dapat terhubung ke Google saat ini. Periksa konfigurasi OAuth lalu coba lagi.');return$this->redirect($returnTo);}
 }
 private function googleRedirectUri():string{return rtrim((string)($_ENV['GOOGLE_REDIRECT_URI']??''),'/')?:rtrim((string)($_ENV['APP_URL']??'http://127.0.0.1:8000'),'/').'/auth/google/callback';}
 private function destinationAfterVerification(array $user):string
 {
  if($user['role']==='admin')return'/admin';
  if($user['role']==='pengelola')return'/pengelola';
  $q=Database::connection()->prepare('SELECT 1 FROM preferensi_user WHERE user_id=:id');$q->execute(['id'=>$user['id_user']]);
  return$q->fetchColumn()?'/':'/onboarding';
 }
 private function finishLogin(array $user):\App\Core\Response
 {
  Auth::login($user);
  $q=Database::connection()->prepare('SELECT email_verified_at FROM users WHERE id_user=:id');$q->execute(['id'=>$user['id_user']]);
  if(!$q->fetchColumn())return$this->redirect('/verifikasi');
  return$this->redirect($this->destinationAfterVerification($user));
 }
 private function googleRequest(string $url,array $data=[],array $headers=[]):array
 {
  $options=['http'=>['method'=>$data?'POST':'GET','header'=>implode("\r\n",[...$headers,...($data?['Content-Type: application/x-www-form-urlencoded','Accept: application/json']:['Accept: application/json'])]),'timeout'=>15,'ignore_errors'=>true]];
  if($data)$options['http']['content']=http_build_query($data);$context=stream_context_create($options);$body=@file_get_contents($url,false,$context);$json=is_string($body)?json_decode($body,true):null;
  if(!is_array($json)||isset($json['error']))throw new \RuntimeException('Google returned an invalid response.');return$json;
 }
 public function verificationRequired(Request $r):\App\Core\Response
 {
  $q=Database::connection()->prepare('SELECT id_user,email,role,email_verified_at FROM users WHERE id_user=:id');$q->execute(['id'=>Auth::id()]);$user=$q->fetch();
  if(!$user)return$this->redirect('/masuk');
  if($user['email_verified_at'])return$this->redirect($this->destinationAfterVerification($user));
  return$this->view('auth/verify-email',['email'=>$user['email'],'role'=>$user['role']]);
 }
 public function verificationStatus(Request $r):\App\Core\Response
 {
  $q=Database::connection()->prepare('SELECT id_user,email,role,email_verified_at FROM users WHERE id_user=:id');$q->execute(['id'=>Auth::id()]);$user=$q->fetch();
  if(!$user)return$this->json(['verified'=>false,'message'=>'Akun tidak ditemukan. Silakan masuk kembali.'],404);
  if(!$user['email_verified_at'])return$this->json(['verified'=>false,'message'=>'Email belum terverifikasi. Halaman ini akan memeriksa kembali secara otomatis.']);
  Session::flash('success','Email berhasil diverifikasi. Selamat melanjutkan di UNCAL.');
  return$this->json(['verified'=>true,'next_url'=>$this->destinationAfterVerification($user)]);
 }
 public function resendVerification(Request $r):\App\Core\Response
 {
  $q=Database::connection()->prepare('SELECT id_user,email,role,email_verified_at FROM users WHERE id_user=:id');$q->execute(['id'=>Auth::id()]);$user=$q->fetch();
  if(!$user){Session::flash('error','Akun tidak ditemukan. Silakan masuk kembali.');return$this->redirect('/masuk');}
  if($user['email_verified_at']){Session::flash('success','Alamat email akun ini sudah terverifikasi.');return$this->redirect($this->destinationAfterVerification($user));}
  $recent=Database::connection()->prepare("SELECT 1 FROM token_email WHERE user_id=:id AND tujuan='verifikasi' AND created_at>now()-interval '1 minute' LIMIT 1");$recent->execute(['id'=>Auth::id()]);
  if($recent->fetchColumn()){Session::flash('success','Tautan verifikasi baru saja dikirim. Periksa kotak masuk atau log email lokal.');return$this->redirect('/verifikasi');}
  $token=(new TokenService())->issue((int)Auth::id(),'verifikasi',1440);$url=rtrim((string)($_ENV['APP_URL']??'http://127.0.0.1:8000'),'/').'/verifikasi-email?token='.rawurlencode($token);
  $html='<p>Silakan verifikasi alamat email untuk akun UNCAL Anda.</p><p><a href="'.htmlspecialchars($url,ENT_QUOTES,'UTF-8').'">Verifikasi alamat email</a></p><p>Tautan berlaku selama 24 jam.</p>';
  MailerFactory::make()->send((string)$user['email'],'Verifikasi email UNCAL',$html);
  Session::flash('success','Tautan verifikasi sudah dikirim. Jika memakai mode email log, buka storage/logs/mail.log untuk menyalin tautannya.');
  return$this->redirect('/verifikasi');
 }
 public function login(Request $r):\App\Core\Response
 {
  if (!\App\Core\LoginThrottle::allowed()) { Session::flash('error','Terlalu banyak percobaan masuk. Coba lagi dalam 15 menit.'); return $this->redirect('/masuk'); }
  $data=$r->input();(new Validator($data))->required('email','Email')->email('email')->required('password','Kata sandi')->throwIfInvalid();
  $q=Database::connection()->prepare("SELECT id_user,nama,email,role,password_hash,email_verified_at FROM users WHERE lower(email)=lower(:email) AND status='aktif' LIMIT 1");$q->execute(['email'=>trim((string)$data['email'])]);$user=$q->fetch();
  if(!$user||!$user['password_hash']||!password_verify((string)$data['password'],$user['password_hash'])){\App\Core\LoginThrottle::failed();Session::flash('error','Email atau kata sandi tidak cocok.');return$this->redirect('/masuk');}
  \App\Core\LoginThrottle::clear();
  if(!$user['email_verified_at']){$sent=$this->sendVerificationLink($user);Session::flash('error',$sent?'Email akun ini belum diverifikasi. Tautan verifikasi baru sudah dikirim; setelah mengekliknya, silakan masuk kembali.':'Email akun ini belum diverifikasi. Periksa tautan di email pendaftaran; tautan baru bisa dikirim setelah jeda satu menit.');return$this->redirect('/masuk');}
  return$this->finishLogin($user);
 }

 private function sendVerificationLink(array $user):bool
 {
  $recent=Database::connection()->prepare("SELECT 1 FROM token_email WHERE user_id=:id AND tujuan='verifikasi' AND created_at>now()-interval '1 minute' LIMIT 1");$recent->execute(['id'=>$user['id_user']]);if($recent->fetchColumn())return false;
  $token=(new TokenService())->issue((int)$user['id_user'],'verifikasi',1440);$url=rtrim((string)($_ENV['APP_URL']??'http://127.0.0.1:8000'),'/').'/verifikasi-email?token='.rawurlencode($token);$html='<p>Silakan verifikasi alamat email akun UNCAL Anda.</p><p><a href="'.htmlspecialchars($url,ENT_QUOTES,'UTF-8').'">Verifikasi email</a></p><p>Tautan berlaku selama 24 jam.</p>';
  return MailerFactory::make()->send((string)$user['email'],'Verifikasi email UNCAL',$html);
 }
 public function register(Request $r):\App\Core\Response
 {
  $d=$r->input();$v=(new Validator($d))->required('nama','Nama')->max('nama',100,'Nama')->required('email','Email')->email('email')->required('password','Kata sandi')->min('password',8,'Kata sandi')->oneOf('role',['wisatawan','pengelola'],'Jenis akun');$v->throwIfInvalid();
  if(($d['password']??'')!==($d['password_confirmation']??'')){Session::flash('error','Konfirmasi kata sandi tidak sama.');return$this->redirect('/daftar');}
  $db=Database::connection();$q=$db->prepare('SELECT 1 FROM users WHERE lower(email)=lower(:email)');$q->execute(['email'=>trim((string)$d['email'])]);if($q->fetchColumn()){Session::flash('error','Email sudah digunakan.');return$this->redirect('/daftar');}
  $db->beginTransaction();try{$q=$db->prepare('INSERT INTO users(nama,email,password_hash,role) VALUES(:nama,:email,:hash,:role) RETURNING id_user');$q->execute(['nama'=>trim($d['nama']),'email'=>mb_strtolower(trim($d['email'])),'hash'=>password_hash((string)$d['password'],PASSWORD_DEFAULT),'role'=>$d['role']]);$id=(int)$q->fetchColumn();$db->prepare('INSERT INTO '.($d['role']==='pengelola'?'pengelola':'wisatawan').'(user_id) VALUES(:id)')->execute(['id'=>$id]);$db->commit();}catch(\Throwable $e){$db->rollBack();throw$e;}
  $email=mb_strtolower(trim((string)$d['email']));$token=(new TokenService())->issue($id,'verifikasi',1440);$url=rtrim((string)($_ENV['APP_URL']??'http://127.0.0.1:8000'),'/').'/verifikasi-email?token='.rawurlencode($token);MailerFactory::make()->send($email,'Verifikasi email UNCAL','<p>Silakan verifikasi email Anda: <a href="'.htmlspecialchars($url,ENT_QUOTES,'UTF-8').'">Verifikasi email</a></p><p>Tautan berlaku selama 24 jam. Setelah verifikasi, wisatawan akan diarahkan untuk mengatur preferensi. Pengelola akan diarahkan ke dasbor.</p>');
  $user=['id_user'=>$id,'nama'=>trim((string)$d['nama']),'email'=>$email,'role'=>(string)$d['role']];Auth::login($user);
  Session::flash('success','Akun berhasil dibuat. Periksa email untuk mengaktifkan akun sebelum melanjutkan.');return$this->redirect('/verifikasi');
 }
 public function verify(Request $r):\App\Core\Response
 {
  $id=(new TokenService())->consume((string)$r->query('token',''),'verifikasi');
  if(!$id){Session::flash('error','Tautan verifikasi tidak valid atau sudah kedaluwarsa. Masuk ke akun lalu kirim tautan baru.');return$this->redirect(Auth::check()?'/verifikasi':'/masuk');}
  $db=Database::connection();$q=$db->prepare('UPDATE users SET email_verified_at=COALESCE(email_verified_at,now()) WHERE id_user=:id');$q->execute(['id'=>$id]);
  $q=$db->prepare('SELECT id_user,nama,email,role,email_verified_at FROM users WHERE id_user=:id');$q->execute(['id'=>$id]);$user=$q->fetch();
  if(!$user){Session::flash('error','Akun tidak ditemukan. Silakan masuk kembali.');return$this->redirect('/masuk');}
  Session::flash('success','Email berhasil diverifikasi.');
  if(Auth::check()&&Auth::id()===$id)return$this->redirect($this->destinationAfterVerification($user));
  return$this->redirect('/masuk');
 }
 public function forgotForm(Request $r):\App\Core\Response{return$this->view('auth/forgot-password');}
 public function requestReset(Request $r):\App\Core\Response{$email=trim((string)$r->input('email',''));(new Validator(['email'=>$email]))->required('email','Email')->email('email')->throwIfInvalid();$q=Database::connection()->prepare('SELECT id_user,nama,email FROM users WHERE lower(email)=lower(:email) LIMIT 1');$q->execute(['email'=>$email]);$user=$q->fetch();if($user){$token=(new TokenService())->issue((int)$user['id_user'],'reset_password',30);$url=($_ENV['APP_URL']??'http://localhost:8000').'/atur-sandi?token='.rawurlencode($token);$html=\App\Core\View::render('mail/reset-password',['nama'=>$user['nama'],'url'=>$url]);MailerFactory::make()->send($user['email'],'Atur ulang kata sandi UNCAL',$html);}Session::flash('success','Jika email terdaftar, tautan pengaturan ulang kata sandi telah dikirim.');return$this->redirect('/lupa-sandi');}
 public function resetForm(Request $r):\App\Core\Response{return$this->view('auth/reset-password',['token'=>(string)$r->query('token','')]);}
 public function reset(Request $r):\App\Core\Response{$d=$r->input();(new Validator($d))->required('token','Token')->required('password','Kata sandi')->min('password',8,'Kata sandi')->throwIfInvalid();if(($d['password']??'')!==($d['password_confirmation']??'')){Session::flash('error','Konfirmasi kata sandi tidak sama.');return$this->redirect('/atur-sandi?token='.rawurlencode((string)$d['token']));}$db=Database::connection();$db->beginTransaction();try{$id=(new TokenService())->consume((string)$d['token'],'reset_password');if(!$id){$db->rollBack();Session::flash('error','Tautan pengaturan ulang tidak valid atau kedaluwarsa.');return$this->redirect('/lupa-sandi');}$q=$db->prepare('UPDATE users SET password_hash=:hash WHERE id_user=:id');$q->execute(['hash'=>password_hash((string)$d['password'],PASSWORD_DEFAULT),'id'=>$id]);$db->commit();}catch(\Throwable $e){if($db->inTransaction())$db->rollBack();throw$e;}Session::flash('success','Kata sandi berhasil diperbarui.');return$this->redirect('/masuk');}
 public function logout(Request $r):\App\Core\Response{Auth::logout();return$this->redirect('/');}
}
