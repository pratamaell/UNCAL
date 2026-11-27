<?php
declare(strict_types=1);
namespace App\Services;

use App\Core\Exceptions\ValidationException;

final class JamOperasional
{
    public const DAYS=['senin'=>'Senin','selasa'=>'Selasa','rabu'=>'Rabu','kamis'=>'Kamis','jumat'=>'Jumat','sabtu'=>'Sabtu','minggu'=>'Minggu'];

    public static function normalize(mixed $input):array
    {
        if(!is_array($input))throw new ValidationException(['jam'=>'Jadwal operasional tidak valid.']);
        $result=[];
        foreach(self::DAYS as $key=>$label){
            $row=$input[$key]??[];if(!is_array($row))$row=[];
            $active=($row['aktif']??'')==='1';$open=trim((string)($row['buka']??''));$close=trim((string)($row['tutup']??''));
            if($active&&(!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/',$open)||!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/',$close)))throw new ValidationException(['jam_'.$key=>"Isi jam buka dan tutup yang valid untuk {$label}."]);
            $result[$key]=['aktif'=>$active,'buka'=>$active?$open:'','tutup'=>$active?$close:''];
        }
        return $result;
    }

    public static function decode(mixed $value):array
    {
        if(is_string($value))$value=json_decode($value,true);
        if(!is_array($value))$value=[];
        $out=[];
        foreach(self::DAYS as $key=>$label){$row=$value[$key]??[];$out[$key]=['aktif'=>is_array($row)&&!empty($row['aktif']),'buka'=>is_array($row)?(string)($row['buka']??''):'','tutup'=>is_array($row)?(string)($row['tutup']??''):''];}
        return $out;
    }

    public static function summary(array $schedule):string
    {
        $lines=[];foreach(self::DAYS as $key=>$label){$row=$schedule[$key]??[];$lines[]=$label.': '.(!empty($row['aktif'])?str_replace(':','.',(string)$row['buka']).'–'.str_replace(':','.',(string)$row['tutup']):'Tutup');}
        return implode("\n",$lines);
    }

    public static function formatForDisplay(mixed $detail,?string $legacy=null):string
    {
        $decoded=is_string($detail)?json_decode($detail,true):$detail;
        if(is_array($decoded)&&$decoded)return self::summary(self::decode($decoded));
        return trim((string)$legacy);
    }
}
