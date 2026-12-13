<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Base Controller providing shared view, redirect, and JSON helpers.
 */
abstract class Controller
{
    protected function view(string $template, array $data = [], ?string $layout = 'layouts/app', int $status = 200): never
    {
        $data['authUser'] = Auth::user();
        $data['flashes'] = Session::consumeFlashes();
        $data['currentPath'] = $data['currentPath'] ?? '';
        $html = View::render($template, $data, $layout);
        Session::clearOldInput();
        Response::html($html, $status);
    }

    protected function json(mixed $data = null, string $message = 'OK', int $status = 200, array $meta = []): never
    {
        Response::json($data, $message, $status, $meta);
    }

    protected function redirect(string $path): never
    {
        Response::redirect(View::url($path));
    }

    protected function back(string $fallback = '/dashboard'): never
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if ($referer !== '') {
            Response::redirect($referer);
        }
        $this->redirect($fallback);
    }
}
