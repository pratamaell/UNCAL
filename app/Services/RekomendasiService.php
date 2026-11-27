<?php
declare(strict_types=1);
namespace App\Services;
final class RekomendasiService
{
 public function rank(array $items,array $preferences):array
 {
  foreach($items as &$item){$score=0;$cats=$preferences['kategori_ids']??[];if(in_array((int)($item['id_kategori']??0),array_map('intval',(array)$cats),true))$score+=40;
   $min=(int)($item['harga_min']??$item['harga_tiket']??0);$max=(int)($item['harga_max']??$item['harga_tiket']??0);$budgetMax=$preferences['budget_max']??null;$budgetMin=(int)($preferences['budget_min']??0);$hasBudget=$budgetMax!==null||$budgetMin>0;$known=!array_key_exists('harga_diketahui',$item)||in_array($item['harga_diketahui'],[true,1,'1','t','true'],true);if($hasBudget&&$known&&($budgetMax===null||$min<=(int)$budgetMax)&&$max>=$budgetMin)$score+=30;
   if(($preferences['kecamatan']??'')!==''&&mb_strtolower((string)($item['kecamatan']??''))===mb_strtolower((string)$preferences['kecamatan']))$score+=20;
   if((float)($item['rating']??0)>=4)$score+=10;$item['rekomendasi_skor']=$score;
  }unset($item);usort($items,static fn($a,$b)=>$b['rekomendasi_skor']<=>$a['rekomendasi_skor']?:((float)($b['rating']??0)<=>(float)($a['rating']??0)));return $items;
 }
}
