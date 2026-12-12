<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Renders plain PHP templates from /templates. Output must be escaped with e().
 */
final class View
{
    /** @var array<string, mixed> */
    private array $shared = [];

    public function __construct(private readonly string $templateDir)
    {
    }

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = [], int $status = 200): Response
    {
        $content = $this->partial($template, $data);
        $page = $this->partial('layout', ['content' => $content, 'title' => $data['title'] ?? null]);
        return new Response($page, $status, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    /** @param array<string, mixed> $data */
    public function partial(string $template, array $data = []): string
    {
        $file = $this->templateDir . '/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("Template not found: {$template}");
        }
        $vars = array_merge($this->shared, $data);
        $view = $this;
        ob_start();
        try {
            (static function (string $__file, array $__vars, View $view): void {
                extract($__vars, EXTR_SKIP);
                require $__file;
            })($file, $vars, $view);
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
