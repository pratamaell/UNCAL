<?php
declare(strict_types=1);
namespace App\Services;
use App\Core\Database;
final class ModerasiService
{
 public function reviewText(string $text):array{$words=Database::connection()->query('SELECT kata FROM blocklist_keyword WHERE aktif=true')->fetchAll(\PDO::FETCH_COLUMN);$hits=[];foreach($words as $word)if($word!==''&&preg_match('/(?<![\pL\pN])'.preg_quote($word,'/').'(?![\pL\pN])/iu',$text))$hits[]=$word;return ['approved'=>$hits===[],'matches'=>$hits];}
}
