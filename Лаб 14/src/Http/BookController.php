<?php
declare(strict_types=1);

namespace App\Http;

use App\Http\Json\ApiException;
use App\Http\Json\JsonBody;
use App\Http\Json\Validator;
use App\Repository\BookRepositoryInterface;
use App\Repository\DuplicateCodeException;

final class BookController
{
    public function __construct(private BookRepositoryInterface $repo) {}

    public function index(Request $request): Response
    {
        $limit = $this->intParam($request->query, 'limit', 20, '/^[1-9][0-9]{0,2}$/', 100, 1, 'invalid_limit');
        $offset = $this->intParam($request->query, 'offset', 0, '/^[0-9]{1,9}$/', PHP_INT_MAX, 0, 'invalid_offset');
        return new Response(200, ['data' => $this->repo->list($limit, $offset)]);
    }

    public function show(Request $request, int $id): Response
    {
        $book = $this->repo->find($id) ?? throw new ApiException(404, 'book_not_found');
        return new Response(200, ['data' => $book]);
    }

    public function create(Request $request): Response
    {
        [$data, $errors] = Validator::validate(JsonBody::read($request));
        if ($errors !== []) {
            throw new ApiException(422, 'validation_failed', $errors);
        }
        try {
            $book = $this->repo->create($data);
        } catch (DuplicateCodeException) {
            throw new ApiException(409, 'duplicate_code', ['code' => ['Код уже существует']]);
        }
        return new Response(201, ['data' => $book], ['Location' => '/api/books/' . $book['id']]);
    }

    public function update(Request $request, int $id): Response
    {
        if ($this->repo->find($id) === null) {
            throw new ApiException(404, 'book_not_found');
        }
        [$data, $errors] = Validator::validate(JsonBody::read($request), true);
        if ($errors !== []) {
            throw new ApiException(422, 'validation_failed', $errors);
        }
        try {
            $book = $this->repo->update($id, $data);
        } catch (DuplicateCodeException) {
            throw new ApiException(409, 'duplicate_code', ['code' => ['Код уже существует']]);
        }
        return new Response(200, ['data' => $book ?? throw new ApiException(404, 'book_not_found')]);
    }

    public function delete(Request $request, int $id): Response
    {
        if (!$this->repo->delete($id)) {
            throw new ApiException(404, 'book_not_found');
        }
        return new Response(204);
    }

    private function intParam(array $query, string $name, int $default, string $regex, int $max, int $min, string $code): int
    {
        if (!array_key_exists($name, $query)) {
            return $default;
        }
        $v = $query[$name];
        if (!is_string($v) || preg_match($regex, $v) !== 1 || (int)$v > $max || (int)$v < $min) {
            throw new ApiException(400, $code, [$name => ['Недопустимое значение параметра']]);
        }
        return (int)$v;
    }
}
