<?php
declare(strict_types=1);
namespace App\Core;
use PDO;
use InvalidArgumentException;
final class QueryBuilder
{
 private array $where=[];private array $bindings=[];private array $orders=[];private ?int $limitValue=null;private ?int $offsetValue=null;private array $columns=['*'];
 public function __construct(private string $table,private ?PDO $db=null){$this->identifier($table);$this->db??=Database::connection();}
 public function select(string ...$columns):self{$this->columns=$columns?:['*'];foreach($this->columns as $column)if($column!=='*')$this->identifier($column);return$this;}
 public function where(string $column,string $operator,mixed $value):self{$this->identifier($column);if(!in_array(strtoupper($operator),['=','<>','!=','>','>=','<','<=','LIKE','ILIKE'],true))throw new InvalidArgumentException('Operator tidak diizinkan.');$key='p'.count($this->bindings);$this->where[]='"'.$column.'" '.$operator.' :'.$key;$this->bindings[$key]=$value;return$this;}
 public function orderBy(string $column,string $direction='ASC'):self{$this->identifier($column);$direction=strtoupper($direction);if(!in_array($direction,['ASC','DESC'],true))throw new InvalidArgumentException('Arah urutan tidak valid.');$this->orders[]='"'.$column.'" '.$direction;return$this;}
 public function limit(int $limit,int $offset=0):self{$this->limitValue=max(1,min(500,$limit));$this->offsetValue=max(0,$offset);return$this;}
 public function get():array{$sql='SELECT '.implode(', ',array_map(fn($v)=>$v==='*'?'*':'"'.$v.'"',$this->columns)).' FROM "'.$this->table.'"';if($this->where)$sql.=' WHERE '.implode(' AND ',$this->where);if($this->orders)$sql.=' ORDER BY '.implode(', ',$this->orders);if($this->limitValue!==null)$sql.=' LIMIT '.$this->limitValue.' OFFSET '.($this->offsetValue??0);$q=$this->db->prepare($sql);$q->execute($this->bindings);return$q->fetchAll();}
 private function identifier(string $value):void{if(!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/',$value))throw new InvalidArgumentException('Nama kolom atau tabel tidak valid.');}
}
