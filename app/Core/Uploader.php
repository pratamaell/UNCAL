<?php
declare(strict_types=1);
namespace App\Core;
use RuntimeException;
final class Uploader
{
    private const TYPES=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    public function image(?array $file,string $directory):string
    {
        if (!in_array($directory, ['listings', 'ulasan', 'profil'], true)) throw new RuntimeException('Tujuan unggahan tidak valid.');
        if(!$file||($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new RuntimeException('Berkas gambar tidak berhasil diunggah.');
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) throw new RuntimeException('Berkas unggahan tidak valid.');
        if(($file['size']??0)>5*1024*1024)throw new RuntimeException('Ukuran gambar maksimal 5 MB.');
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);if(!isset(self::TYPES[$mime]) || @getimagesize($file['tmp_name']) === false)throw new RuntimeException('Format gambar harus JPG, PNG, atau WebP yang valid.');
        $target=BASE_PATH.'/public/uploads/'.trim($directory,'/');if(!is_dir($target)&&!mkdir($target,0750,true)&&!is_dir($target))throw new RuntimeException('Folder unggahan tidak dapat dibuat.');
        $name=bin2hex(random_bytes(20)).'.'.self::TYPES[$mime];if(!move_uploaded_file($file['tmp_name'],$target.'/'.$name))throw new RuntimeException('Gambar gagal disimpan.');
        return '/uploads/'.trim($directory,'/').'/'.$name;
    }

    public function privateImage(?array $file):string
    {
        return $this->privateEvidence($file);
    }

    public function privateEvidence(?array $file):string
    {
        if(!$file||($file['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_OK)throw new RuntimeException('Berkas bukti tidak berhasil diunggah.');
        if(!isset($file['tmp_name'])||!is_uploaded_file($file['tmp_name']))throw new RuntimeException('Berkas unggahan tidak valid.');
        if(($file['size']??0)>5*1024*1024)throw new RuntimeException('Ukuran bukti maksimal 5 MB.');
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if(isset(self::TYPES[$mime])){if(@getimagesize($file['tmp_name'])===false)throw new RuntimeException('Format gambar bukti tidak valid.');$extension=self::TYPES[$mime];}
        elseif($mime==='application/pdf'&&file_get_contents($file['tmp_name'],false,null,0,5)==='%PDF-')$extension='pdf';
        else throw new RuntimeException('Bukti harus berupa JPG, PNG, WebP, atau PDF yang valid.');
        $target=BASE_PATH.'/storage/private/akses-listing';if(!is_dir($target)&&!mkdir($target,0750,true)&&!is_dir($target))throw new RuntimeException('Folder bukti privat tidak dapat dibuat.');
        $name=bin2hex(random_bytes(20)).'.'.$extension;if(!move_uploaded_file($file['tmp_name'],$target.'/'.$name))throw new RuntimeException('Bukti gagal disimpan.');
        return 'private://akses-listing/'.$name;
    }

}
