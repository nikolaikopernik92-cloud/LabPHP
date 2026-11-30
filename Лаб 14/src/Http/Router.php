<?php
declare(strict_types=1);

namespace App\Http;

use App\Http\Json\ApiException;

final class Router
{
    private array $routes = [];
    public ?string $lastRoute = null; // нормализованное имя маршрута для журнала

    public function add(string $method, string $pattern, callable $handler): void
    {
        $regex = '#^' . str_replace('{id}', '([1-9][0-9]{0,17})', $pattern) . '$#';
        $this->routes[] = [$method, $regex, $pattern, $handler];
    }

    public function dispatch(Request $request): Response
    {
        $allowed = [];
        foreach ($this->routes as [$method, $regex, $pattern, $handler]) {
            if (preg_match($regex, $request->path, $m) !== 1) {
                continue;
            }
            $this->lastRoute ??= $pattern;
            if ($method !== $request->method) {
                $allowed[] = $method;
                continue;
            }
            $this->lastRoute = $pattern;
            return $handler($request, array_map('intval', array_slice($m, 1)));
        }
        if ($allowed !== []) {
            throw new ApiException(405, 'method_not_allowed', [], ['Allow' => implode(', ', array_unique($allowed))]);
        }
        throw new ApiException(404, 'not_found');
    }
}
