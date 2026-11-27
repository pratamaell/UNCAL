<?php

namespace App\Core;

final class View
{
    public function __construct(private string $viewsDir) {}

    public function render(string $template, array $data = [], ?string $layout = 'layouts/wisatawan'): string
    {
        $content = $this->capture($template, $data);
        return $layout ? $this->capture($layout, $data + ['content' => $content]) : $content;
    }

    private function capture(string $template, array $data): string
    {
        $file = $this->viewsDir . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View tidak ditemukan: $template");
        }
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        return ob_get_clean();
    }
}
