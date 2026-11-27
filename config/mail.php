<?php
declare(strict_types=1);
return ['driver'=>\App\Core\Env::get('MAIL_DRIVER','log'),'host'=>\App\Core\Env::get('MAIL_HOST',''),'port'=>(int)\App\Core\Env::get('MAIL_PORT','587'),'encryption'=>\App\Core\Env::get('MAIL_ENCRYPTION','tls'),'username'=>\App\Core\Env::get('MAIL_USERNAME',''),'password'=>\App\Core\Env::get('MAIL_PASSWORD',''),'from_address'=>\App\Core\Env::get('MAIL_FROM_ADDRESS','noreply@uncal.local'),'from_name'=>\App\Core\Env::get('MAIL_FROM_NAME','UNCAL')];
