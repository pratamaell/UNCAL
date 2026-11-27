<?php

namespace App\Core;

use App\Core\Exceptions\HttpException;
use Throwable;

/** Front controller: menerima request, menjalankan router, menangani error. */
final class App
{
    public function __construct(private Router $router, private View $view) {}

    public function run(Request $request): void
    {
        try {
            $response = $this->router->dispatch($request, $this->view);
        } catch (HttpException $e) {
            $response = $this->errorPage($e->status(), $e->getMessage());
        } catch (Throwable $e) {
            error_log((string) $e, 3, dirname(__DIR__, 2) . '/storage/logs/error.log');
            $pesan = Env::get('APP_DEBUG') ? $e->getMessage() : 'Terjadi kesalahan. Coba lagi.';
            $response = $this->errorPage(500, $pesan);
        }
        $response->send();
    }

    private function errorPage(int $status, string $pesan): Response
    {
        $template = in_array($status, [403, 404], true) ? "errors/$status" : 'errors/500';
        return new Response($this->view->render($template, ['galat' => $pesan, 'judul' => 'Galat ' . $status]), $status);
    }
}
