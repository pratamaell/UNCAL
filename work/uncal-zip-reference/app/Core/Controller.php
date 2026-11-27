<?php

namespace App\Core;

use App\Core\Exceptions\ValidationException;

/**
 * Induk semua controller (abstract): menyediakan view(), redirect(), validate().
 */
abstract class Controller
{
    public function __construct(protected View $view) {}

    protected function view(string $template, array $data = [], ?string $layout = 'layouts/wisatawan'): Response
    {
        $data += [
            'errors' => Session::pull('errors', []),
            'old' => Session::pull('old', []),
            'pesan' => Session::pull('pesan'),
        ];
        return new Response($this->view->render($template, $data, $layout));
    }

    protected function redirect(string $to, ?string $pesan = null): Response
    {
        if ($pesan) {
            Session::flash('pesan', $pesan);
        }
        return Response::redirect($to);
    }

    /** Jika gagal, simpan error + input lama lalu kembali ke form. */
    protected function validate(Request $request, array $rules, string $backTo): array|Response
    {
        try {
            return Validator::validate($request->all(), $rules);
        } catch (ValidationException $e) {
            Session::flash('errors', $e->errors);
            Session::flash('old', array_diff_key($e->old, ['password' => 1, '_csrf' => 1]));
            return Response::redirect($backTo);
        }
    }
}
