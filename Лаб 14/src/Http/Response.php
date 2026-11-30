<?php
declare(strict_types=1);

namespace App\Http;

final class Response
{
    public function __construct(
        public readonly int $status,
        public readonly ?array $body = null,
        public readonly array $headers = [],
    ) {}

    public function withHeaders(array $headers): self
    {
        return new self($this->status, $this->body, $headers + $this->headers);
    }

    public function send(): void
    {
        // Сначала кодируем: при ошибке кодирования заголовки ещё не отправлены.
        $json = $this->body === null
            ? null
            : json_encode($this->body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        http_response_code($this->status);
        if ($json === null) {
            header_remove('Content-Type');
        } else {
            header('Content-Type: application/json; charset=UTF-8');
        }
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        if ($json !== null) {
            echo $json;
        }
    }
}
