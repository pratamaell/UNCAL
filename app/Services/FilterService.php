<?php
declare(strict_types=1);
namespace App\Services;
final class FilterService
{
 public function normalize(array $input):array{$budgets=(array)($input['budget']??[]);if(isset($input['budget'])&&!is_array($input['budget']))$budgets=[$input['budget']];$categories=(array)($input['kategori']??[]);if(isset($input['kategori'])&&!is_array($input['kategori']))$categories=[$input['kategori']];return ['q'=>trim((string)($input['q']??'')),'jenis'=>in_array(($input['jenis']??''),['wisata','umkm'],true)?$input['jenis']:'','kategori'=>array_values(array_unique(array_filter(array_map('strval',$categories),static fn($v)=>$v!==''))),'kecamatan'=>trim((string)($input['kecamatan']??'')),'budget'=>array_values(array_unique(array_intersect(array_map('strval',$budgets),['gratis','murah','sedang','mahal']))),'min'=>isset($input['min'])&&is_numeric($input['min'])?max(0,(int)$input['min']):'','max'=>isset($input['max'])&&is_numeric($input['max'])?max(0,(int)$input['max']):''];}
 public function budgetLabel(int $min,int $max):string{if($max===0)return 'Gratis';if($max<=25000)return 'Murah';if($max<=75000)return 'Sedang';return 'Mahal';}
}
