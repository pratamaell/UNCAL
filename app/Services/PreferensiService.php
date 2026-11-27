<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\Database;
final class PreferensiService
{
 public function get(int $userId):array{$q=Database::connection()->prepare('SELECT kategori_ids,budget_min,budget_max,kecamatan FROM preferensi_user WHERE user_id=:id');$q->execute(['id'=>$userId]);$row=$q->fetch();if(!$row)return[];$row['kategori_ids']=array_values(array_filter(array_map('intval',explode(',',trim((string)$row['kategori_ids'],'{}')))));return$row;}
 public function save(int $userId,array $data):void{$ids=array_values(array_filter(array_map('intval',(array)($data['kategori_ids']??[])),static fn($v)=>$v>0));$sql="INSERT INTO preferensi_user(user_id,kategori_ids,budget_min,budget_max,kecamatan) VALUES(:id,CAST(:cats AS int[]),:min,:max,:kec) ON CONFLICT(user_id) DO UPDATE SET kategori_ids=EXCLUDED.kategori_ids,budget_min=EXCLUDED.budget_min,budget_max=EXCLUDED.budget_max,kecamatan=EXCLUDED.kecamatan";Database::connection()->prepare($sql)->execute(['id'=>$userId,'cats'=>'{'.implode(',',$ids).'}','min'=>max(0,(int)($data['budget_min']??0)),'max'=>isset($data['budget_max'])&&$data['budget_max']!==''?max(0,(int)$data['budget_max']):null,'kec'=>trim((string)($data['kecamatan']??''))?:null]);}
}
