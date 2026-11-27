<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\User;

/** UC-01 (sebagian): masuk dan keluar. Daftar & verifikasi email menyusul. */
final class AuthController extends Controller
{
    public function formMasuk(Request $request): Response
    {
        if (User::current()) {
            return $this->redirect('/');
        }
        return $this->view('auth/masuk', ['judul' => 'Masuk'], 'layouts/auth');
    }

    public function masuk(Request $request): Response
    {
        $data = $this->validate($request, ['email' => 'required|email', 'password' => 'required'], '/masuk');
        if ($data instanceof Response) {
            return $data;
        }

        $user = User::findByEmail($data['email']);
        if (!$user || !$user->checkPassword($data['password'])) {
            // UC-01 A2: pesan umum, tidak membocorkan email mana yang terdaftar
            Session::flash('errors', ['umum' => 'Email atau kata sandi salah']);
            Session::flash('old', ['email' => $data['email'], 'peran' => $request->input('peran')]);
            return $this->redirect('/masuk');
        }

        session_regenerate_id(true);
        Session::put('user_id', $user->id());
        return $this->redirect($user->halamanAwal());
    }

    public function keluar(Request $request): Response
    {
        $_SESSION = [];
        session_regenerate_id(true);
        return $this->redirect('/masuk', 'Kamu sudah keluar.');
    }
}
