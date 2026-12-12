<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Minimal router. Placeholders: {id} matches digits, {name} matches any segment.
 */
final class Router
{
    /** @var list<array{method: string, regex: string, handler: callable, public: bool}> */
    private array $routes = [];

    public function get(string $pattern, callable $handler, bool $public = false): void
    {
        $this->add('GET', $pattern, $handler, $public);
    }

    public function post(string $pattern, callable $handler, bool $public = false): void
    {
        $this->add('POST', $pattern, $handler, $public);
    }

    private function add(string $method, string $pattern, callable $handler, bool $public): void
    {
        $regex = preg_replace_callback(
            '/\{(\w+)\}/',
            static fn (array $m): string => $m[1] === 'id' || str_ends_with($m[1], 'Id')
                ? '(?P<' . $m[1] . '>\d+)'
                : '(?P<' . $m[1] . '>[^/]+)',
            $pattern
        );
        $this->routes[] = ['method' => $method, 'regex' => '#^' . $regex . '$#', 'handler' => $handler, 'public' => $public];
    }

    /**
     * @return array{handler: callable, params: array<string, string>, public: bool}
     */
    public function match(string $method, string $path): array
    {
        $allowed = false;
        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $path, $m) !== 1) {
                continue;
            }
            $allowed = true;
            if ($route['method'] !== $method) {
                continue;
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            return ['handler' => $route['handler'], 'params' => $params, 'public' => $route['public']];
        }
        throw $allowed ? new HttpException(405, 'Methode nicht erlaubt.') : HttpException::notFound();
    }
}
