<?php
declare(strict_types=1);
namespace App\Core;
final class Paginator
{
    public function __construct(public readonly array $items,public readonly int $page,public readonly int $perPage,public readonly int $total){}
    public function pages():int{return max(1,(int)ceil($this->total/$this->perPage));}
    public static function fromQuery(string $sql,array $params=[],int $page=1,int $perPage=12,?\PDO $db=null):self
    {
        $db??=Database::connection();$page=max(1,$page);$perPage=max(1,min(60,$perPage));
        $count=$db->prepare('SELECT COUNT(*) FROM ('.$sql.') AS page_count');$count->execute($params);$total=(int)$count->fetchColumn();
        $stmt=$db->prepare($sql.' LIMIT :limit OFFSET :offset');foreach($params as $key=>$value)$stmt->bindValue(is_int($key)?$key+1:$key,$value);$stmt->bindValue(':limit',$perPage,\PDO::PARAM_INT);$stmt->bindValue(':offset',($page-1)*$perPage,\PDO::PARAM_INT);$stmt->execute();
        return new self($stmt->fetchAll(),$page,$perPage,$total);
    }
}
