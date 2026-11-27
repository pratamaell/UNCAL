<?php
declare(strict_types=1);
namespace App\Core;
abstract class Controller
{
    protected function view(string $name,array $data=[],int $status=200):Response{return Response::html(View::render($name,$data),$status);}
    protected function json(array $data,int $status=200):Response{return Response::json($data,$status);}
    protected function redirect(string $url,int $status=302):Response{return Response::redirect($url,$status);}
}
