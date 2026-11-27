<?php
declare(strict_types=1);
namespace App\Models;
use App\Core\Model;
abstract class RecordModel extends Model
{
    protected const TABLE='';
    protected const PRIMARY='id';
    public function findById(int $id):?array{$table=static::TABLE;$primary=static::PRIMARY;$q=$this->db->prepare("SELECT * FROM {$table} WHERE {$primary}=:id LIMIT 1");$q->execute(['id'=>$id]);return$q->fetch()?:null;}
    public function latest(int $limit=50):array{$table=static::TABLE;$limit=max(1,min(200,$limit));return$this->db->query("SELECT * FROM {$table} ORDER BY 1 DESC LIMIT {$limit}")->fetchAll();}
}
