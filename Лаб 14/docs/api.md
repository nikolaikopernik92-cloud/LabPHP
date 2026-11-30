# Контракт API: books (вариант 2)

## Ресурс
| Поле | Тип | Правило |
|---|---|---|
| id | integer | назначает сервер, в запросе запрещён |
| code | string | `^[A-Z]{2,6}[0-9]{2,4}$`, уникален |
| title | string | после trim 1–150 символов |
| copies | integer | 1–100; строка и дробное число отклоняются; null запрещён |

## Операции
| Операция | Метод и URI | Успех | Ошибки |
|---|---|---|---|
| Список | GET /api/books?limit=&offset= | 200 `data[]` | 400 (limit 1–100, offset ≥ 0) |
| Чтение | GET /api/books/{id} | 200 `data` | 404 |
| Создание | POST /api/books | 201 `data` + `Location` | 400 409 413 415 422 |
| Изменение | PATCH /api/books/{id} | 200 `data` | 400 404 409 413 415 422 |
| Удаление | DELETE /api/books/{id} | 204 без тела | 404 |

Известный URI с чужим методом: 405 + `Allow`. Неизвестный путь: 404. Повторное DELETE: 404.
PATCH: отсутствующий ключ = «не менять»; `{}` → 422 (`errors._body`).

## Формат ошибок (`application/problem+json`)
```json
{"title":"Ошибка валидации","status":422,"code":"validation_failed",
 "errors":{"copies":["Ожидается integer от 1 до 100"]},"request_id":"<32 hex>"}
```
Коды: `invalid_json`, `empty_body`, `object_required` (400); `payload_too_large` (413, > 64 KiB);
`unsupported_media_type` (415); `validation_failed` (422); `duplicate_code` (409);
`book_not_found`, `not_found` (404); `method_not_allowed` (405); `internal_error` (500, без `errors`, SQL и путей).
Каждый ответ содержит заголовок `X-Request-ID`.

## Примеры
```bash
curl -i -X POST http://127.0.0.1:8000/api/books -H 'Content-Type: application/json' \
  -d '{"code":"BK1001","title":"Книга","copies":5}'
curl -i -X PATCH http://127.0.0.1:8000/api/books/1 -H 'Content-Type: application/json' -d '{"copies":7}'
curl -i -X DELETE http://127.0.0.1:8000/api/books/1
```
