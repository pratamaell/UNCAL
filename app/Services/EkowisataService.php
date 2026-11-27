<?php
declare(strict_types=1);
namespace App\Services;
final class EkowisataService{public function qualifies(array $criteria):bool{for($i=1;$i<=5;$i++)if(empty($criteria['k'.$i]))return false;return true;}}
