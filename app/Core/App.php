<?php
declare(strict_types=1);
namespace App\Core;
use App\Core\Exceptions\ForbiddenException;
use App\Core\Exceptions\BadRequestException;
use App\Core\Exceptions\NotFoundException;
use App\Core\Exceptions\ValidationException;
final class App
{
    public function run(Request $request):void
    {
        if (filter_var(Env::get('MAINTENANCE_MODE', 'false'), FILTER_VALIDATE_BOOL)) {
            Response::html(View::render('maintenance'), 503)->send();
            return;
        }
        $router=new Router();foreach(['web.php','pengelola.php','admin.php'] as $file){$path=BASE_PATH.'/routes/'.$file;if(is_file($path))(require $path)($router);}
        try { $router->dispatch($request)->send(); }
        catch (BadRequestException $e) { Response::html(View::render('errors/400'), 400)->send(); }
        catch (NotFoundException $e) { Response::html(View::render('errors/404'), 404)->send(); }
        catch (ForbiddenException $e) { Response::html(View::render('errors/403', ['message'=>$e->getMessage()]), 403)->send(); }
        catch (ValidationException $e) { Response::html(View::render('errors/422',['errors'=>$e->errors()]), 422)->send(); }
    }
}
