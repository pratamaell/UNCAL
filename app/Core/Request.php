<?php
declare(strict_types=1);
namespace App\Core;
final class Request
{
    public function __construct(private string $method,private string $uri,private array $query=[],private array $body=[],private array $files=[],private array $server=[]) {}
    public static function capture(): self
    {
        $method=strtoupper($_SERVER['REQUEST_METHOD']??'GET'); $body=$_POST;
        if ($method==='POST' && str_contains(strtolower($_SERVER['CONTENT_TYPE']??''),'application/json')) { $decoded=json_decode(file_get_contents('php://input')?:'',true); if(is_array($decoded))$body=$decoded; }
        if($method==='POST'&&isset($body['_method'])){$override=strtoupper((string)$body['_method']);if(in_array($override,['PUT','PATCH','DELETE'],true))$method=$override;}
        return new self($method,parse_url($_SERVER['REQUEST_URI']??'/',PHP_URL_PATH)?:'/',$_GET,$body,$_FILES,$_SERVER);
    }
    public function method(): string{return $this->method;}
    public function path(): string{return '/'.trim(rawurldecode($this->uri),'/');}
    public function query(?string $key=null,mixed $default=null): mixed{return $key===null?$this->query:($this->query[$key]??$default);}
    public function input(?string $key=null,mixed $default=null): mixed{return $key===null?$this->body:($this->body[$key]??$default);}
    public function file(string $key): ?array{return $this->files[$key]??null;}
    public function header(string $name,?string $default=null): ?string{return $this->server['HTTP_'.strtoupper(str_replace('-','_',$name))]??$default;}
    public function isAjax(): bool{return strtolower($this->header('X-Requested-With','')??'')==='xmlhttprequest';}
}
