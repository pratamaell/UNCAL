<?php

namespace App\Core\Exceptions;

final class NotFoundException extends HttpException
{
    public function __construct(string $message = 'Halaman tidak ditemukan')
    {
        parent::__construct(404, $message);
    }
}
