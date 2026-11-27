<?php
declare(strict_types=1);
return ['name'=>'UNCAL','timezone'=>'Asia/Jakarta','debug'=>filter_var(\App\Core\Env::get('APP_DEBUG','false'),FILTER_VALIDATE_BOOL),'base_url'=>rtrim(\App\Core\Env::get('APP_URL',''), '/')];
