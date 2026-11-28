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
use App\Core\Validator;
use App\Services\AdminAuditService;
use PDOException;

final class CategoryController extends Controller
{
    public function index(Request $request): \App\Core\Response
    {
        $items=Database::connection()->query("SELECT k.id_kategori,k.nama_kategori,(SELECT count(*) FROM tempat_wisata w WHERE w.id_kategori=k.id_kategori)+(SELECT count(*) FROM umkm m WHERE m.id_kategori=k.id_kategori) jumlah FROM kategori k ORDER BY k.nama_kategori")->fetchAll();
        return $this->view('admin/categories',['items'=>$items]);
    }

    public function create(Request $request): \App\Core\Response
    {
        $name=trim((string)$request->input('nama_kategori',''));
        (new Validator(['nama_kategori'=>$name]))->required('nama_kategori','Nama kategori')->min('nama_kategori',2,'Nama kategori')->max('nama_kategori',100,'Nama kategori')->throwIfInvalid();
        $db=Database::connection();
        try {$q=$db->prepare('INSERT INTO kategori(nama_kategori) VALUES(:name) RETURNING id_kategori');$q->execute(['name'=>$name]);$id=(int)$q->fetchColumn();(new AdminAuditService())->record($db,(int)Auth::id(),'kategori_ditambahkan','kategori',$id,$name,'ditambahkan',null);}
        catch(PDOException $e){if($e->getCode()==='23505')throw new ValidationException(['nama_kategori'=>'Nama kategori tersebut sudah digunakan.']);throw $e;}
        Session::flash('success','Kategori berhasil ditambahkan.');return $this->redirect('/admin/kategori');
    }

    public function update(Request $request,string $id): \App\Core\Response
    {
        $name=trim((string)$request->input('nama_kategori',''));
        (new Validator(['nama_kategori'=>$name]))->required('nama_kategori','Nama kategori')->min('nama_kategori',2,'Nama kategori')->max('nama_kategori',100,'Nama kategori')->throwIfInvalid();
        $db=Database::connection();
        try {$q=$db->prepare('UPDATE kategori SET nama_kategori=:name WHERE id_kategori=:id RETURNING nama_kategori');$q->execute(['name'=>$name,'id'=>(int)$id]);$old=$q->fetchColumn();if($old===false)throw new NotFoundException('Kategori tidak ditemukan.');(new AdminAuditService())->record($db,(int)Auth::id(),'kategori_diubah','kategori',(int)$id,$name,'diubah','Nama sebelumnya: '.$old);}
        catch(PDOException $e){if($e->getCode()==='23505')throw new ValidationException(['nama_kategori'=>'Nama kategori tersebut sudah digunakan.']);throw $e;}
        Session::flash('success','Nama kategori berhasil diperbarui.');return $this->redirect('/admin/kategori');
    }

    public function delete(Request $request,string $id): \App\Core\Response
    {
        $db=Database::connection();$db->beginTransaction();
        try {
            $q=$db->prepare('SELECT nama_kategori FROM kategori WHERE id_kategori=:id FOR UPDATE');$q->execute(['id'=>(int)$id]);$name=$q->fetchColumn();
            if($name===false)throw new NotFoundException('Kategori tidak ditemukan.');
            $q=$db->prepare('SELECT (SELECT count(*) FROM tempat_wisata WHERE id_kategori=:id1)+(SELECT count(*) FROM umkm WHERE id_kategori=:id2)');$q->execute(['id1'=>(int)$id,'id2'=>(int)$id]);
            if((int)$q->fetchColumn()>0)throw new ValidationException(['kategori'=>'Kategori masih dipakai listing. Pindahkan listing ke kategori lain sebelum menghapusnya.']);
            $db->prepare('DELETE FROM kategori WHERE id_kategori=:id')->execute(['id'=>(int)$id]);
            (new AdminAuditService())->record($db,(int)Auth::id(),'kategori_dihapus','kategori',(int)$id,(string)$name,'dihapus',null);
            $db->commit();
        } catch(\Throwable $e) { if($db->inTransaction())$db->rollBack(); throw $e; }
        Session::flash('success','Kategori berhasil dihapus.');return $this->redirect('/admin/kategori');
    }
}
