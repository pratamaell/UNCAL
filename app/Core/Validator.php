<?php
declare(strict_types=1);
namespace App\Core;

final class Validator
{
    private array $errors=[];
    public function __construct(private array $data){}
    public function required(string $field,string $label):self{if(!isset($this->data[$field])||trim((string)$this->data[$field])==='')$this->errors[$field]="{$label} wajib diisi.";return $this;}
    public function email(string $field,string $label='Email'):self{if(isset($this->data[$field])&&$this->data[$field]!==''&&!filter_var($this->data[$field],FILTER_VALIDATE_EMAIL))$this->errors[$field]="{$label} tidak valid.";return $this;}
    public function min(string $field,int $length,string $label):self{if(isset($this->data[$field])&&mb_strlen((string)$this->data[$field])<$length)$this->errors[$field]="{$label} minimal {$length} karakter.";return $this;}
    public function max(string $field,int $length,string $label):self{if(isset($this->data[$field])&&mb_strlen((string)$this->data[$field])>$length)$this->errors[$field]="{$label} maksimal {$length} karakter.";return $this;}
    public function oneOf(string $field,array $values,string $label):self{if(!isset($this->data[$field])||!in_array($this->data[$field],$values,true))$this->errors[$field]="{$label} tidak valid.";return $this;}
    public function errors():array{return $this->errors;}
    public function valid():bool{return $this->errors===[];}
    public function throwIfInvalid():void{if(!$this->valid())throw new Exceptions\ValidationException($this->errors);}
}
