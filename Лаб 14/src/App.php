<?php
declare(strict_types=1);

namespace App;

use App\Http\BookController;
use App\Http\Json\ApiException;
use App\Http\Request;
use App\Http\Response;
use App\Http\Router;
use Closure;
use Throwable;

final class App
{
    private const PROBLEM = 'application/problem+json; charset=UTF-8';

    public function __construct(private Closure $repoFactory, private Logger $logger) {}

    public function run(Request $request): void
    {
        $start = hrtime(true);
        $requestId = bin2hex(random_bytes(16));
        $router = new Router();
        $this->routes($router);
        $exceptionClass = null;

        try {
            $response = $router->dispatch($request);
        } catch (ApiException $e) {
            $response = $this->problem($e->status, $e->apiCode, $e->errors, $requestId, $e->headers);
        } catch (Throwable $e) {
            $exceptionClass = get_class($e);
            $response = $this->problem(500, 'internal_error', [], $requestId);
        }

        $response = $response->withHeaders(['X-Request-ID' => $requestId]);
        try {
            $response->send();
        } catch (Throwable $e) { // например, JsonException до отправки заголовков
            $exceptionClass = get_class($e);
            $response = $this->problem(500, 'internal_error', [], $requestId)
                ->withHeaders(['X-Request-ID' => $requestId]);
            $response->send();
        }

        $level = $response->status >= 500 ? 'error' : ($response->status >= 400 ? 'warning' : 'info');
        $context = [
            'request_id' => $requestId,
            'event' => 'api_request',
            'method' => substr($request->method, 0, 10),
            'route' => $router->lastRoute ?? 'unmatched',
            'status' => $response->status,
            'duration_ms' => round((hrtime(true) - $start) / 1e6, 2),
        ];
        if ($exceptionClass !== null) {
            $context['exception_class'] = $exceptionClass;
        }
        $this->logger->log($level, $context);
    }

    private function routes(Router $router): void
    {
        $controller = null;
        $ctl = function () use (&$controller): BookController {
            return $controller ??= new BookController(($this->repoFactory)());
        };
        $router->add('GET', '/api/books', fn ($r, $p) => $ctl()->index($r));
        $router->add('POST', '/api/books', fn ($r, $p) => $ctl()->create($r));
        $router->add('GET', '/api/books/{id}', fn ($r, $p) => $ctl()->show($r, $p[0]));
        $router->add('PATCH', '/api/books/{id}', fn ($r, $p) => $ctl()->update($r, $p[0]));
        $router->add('DELETE', '/api/books/{id}', fn ($r, $p) => $ctl()->delete($r, $p[0]));
    }

    private function problem(int $status, string $code, array $errors, string $requestId, array $extra = []): Response
    {
        $title = match ($status) {
            400 => 'Некорректный запрос',
            404 => 'Не найдено',
            405 => 'Метод не разрешён',
            409 => 'Конфликт состояния',
            413 => 'Слишком большое тело запроса',
            415 => 'Неподдерживаемый тип содержимого',
            422 => 'Ошибка валидации',
            500 => 'Внутренняя ошибка',
            default => 'Запрос отклонён',
        };
        $body = ['title' => $title, 'status' => $status, 'code' => $code];
        if ($status < 500) {
            $body['errors'] = (object)$errors;
        }
        $body['request_id'] = $requestId;
        return new Response($status, $body, ['Content-Type' => self::PROBLEM] + $extra);
    }
}
