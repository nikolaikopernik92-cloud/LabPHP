<?php
declare(strict_types=1);

use App\App;
use App\Database;
use App\Http\Request;
use App\Logger;
use App\Repository\PdoBookRepository;

$root = require dirname(__DIR__) . '/src/bootstrap.php';

(new App(
    static fn () => new PdoBookRepository(Database::connect()),
    new Logger($root . '/storage/app.log'),
))->run(Request::fromGlobals());
