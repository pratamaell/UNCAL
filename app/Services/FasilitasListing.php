<?php
declare(strict_types=1);
namespace App\Services;

final class FasilitasListing
{
    public const OPTIONS=['Parkir','Toilet','Musala','Tempat makan','Akses kursi roda','Ruang menyusui','Area bermain'];
    public static function normalize(mixed $values):array
    {
        if(!is_array($values))return [];
        return array_values(array_intersect(self::OPTIONS,array_unique(array_map('strval',$values))));
    }
    public static function decode(mixed $values):array
    {
        if(is_string($values)){
            $raw=trim($values,'{}');
            $values=$raw===''?[]:str_getcsv($raw,',','"','\\');
        }
        return self::normalize($values);
    }
}
