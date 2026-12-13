<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * View renderer with layout support, escaping, INR formatting, and DD-MM-YYYY date helpers.
 */
final class View
{
    private static string $basePath = '';

    public static function setBasePath(string $basePath): void
    {
        self::$basePath = rtrim($basePath, '/');
    }

    public static function render(string $template, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $viewDir = dirname(__DIR__) . '/Views';
        $templateFile = $viewDir . '/' . ltrim($template, '/') . '.php';
        if (!is_file($templateFile)) {
            throw new RuntimeException("View template not found: {$template}");
        }

        $content = self::renderFile($templateFile, $data);

        if ($layout !== null) {
            $layoutFile = $viewDir . '/' . ltrim($layout, '/') . '.php';
            if (!is_file($layoutFile)) {
                throw new RuntimeException("Layout not found: {$layout}");
            }
            $data['content'] = $content;
            return self::renderFile($layoutFile, $data);
        }

        return $content;
    }

    public static function partial(string $partial, array $data = []): string
    {
        $file = dirname(__DIR__) . '/Views/' . ltrim($partial, '/') . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Partial not found: {$partial}");
        }
        return self::renderFile($file, $data);
    }

    public static function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function url(string $path = '/'): string
    {
        $clean = '/' . ltrim($path, '/');
        return (self::$basePath === '' ? '' : self::$basePath) . ($clean === '/' ? '/' : $clean);
    }

    public static function asset(string $path): string
    {
        $clean = ltrim($path, '/');
        return self::url('/assets/' . $clean);
    }

    public static function formatDate(?string $date, bool $withTime = false): string
    {
        if (!$date) {
            return '-';
        }
        $ts = strtotime($date);
        if ($ts === false) {
            return $date;
        }
        return date($withTime ? 'd-m-Y h:i A' : 'd-m-Y', $ts);
    }

    public static function formatInr(string|int|float $amount, bool $withSymbol = true): string
    {
        $num = (float) $amount;
        $negative = $num < 0;
        $abs = number_format(abs($num), 2, '.', '');
        [$intPart, $decPart] = explode('.', $abs);

        if (strlen($intPart) > 3) {
            $lastThree = substr($intPart, -3);
            $rest = substr($intPart, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) ?? $rest;
            $formatted = $rest . ',' . $lastThree . '.' . $decPart;
        } else {
            $formatted = $intPart . '.' . $decPart;
        }

        $prefix = ($negative ? '-' : '') . ($withSymbol ? '₹ ' : '');
        return $prefix . $formatted;
    }

    private static function renderFile(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
    }
}
