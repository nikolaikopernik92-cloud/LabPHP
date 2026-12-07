<?php
declare(strict_types=1);
namespace Tests\Unit;

use App\ProjectValidator;
use App\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProjectValidatorTest extends TestCase
{
    private function ok(array $over = []): array
    {
        return array_merge(['code' => 'PRJ-001', 'title' => 'Demo', 'team_size' => 5], $over);
    }

    public function testValidInputIsNormalized(): void
    {
        $r = (new ProjectValidator())->validate($this->ok(['title' => '  Demo  ']));
        self::assertSame(['code' => 'PRJ-001', 'title' => 'Demo', 'team_size' => 5], $r);
    }

    public function testEmptyTitleRejected(): void
    {
        try { (new ProjectValidator())->validate($this->ok(['title' => '   '])); self::fail('no exception'); }
        catch (ValidationException $e) { self::assertArrayHasKey('title', $e->errors); }
    }

    public function testBadCodeRejected(): void
    {
        try { (new ProjectValidator())->validate($this->ok(['code' => 'a b'])); self::fail('no exception'); }
        catch (ValidationException $e) { self::assertArrayHasKey('code', $e->errors); }
    }

    #[DataProvider('badTeamSizes')]
    public function testBadTeamSizeRejectedAtJsonBoundary(mixed $v): void
    {
        try { (new ProjectValidator())->validate($this->ok(['team_size' => $v])); self::fail('no exception'); }
        catch (ValidationException $e) {
            self::assertSame(['team_size'], array_keys($e->errors));
        }
    }

    public static function badTeamSizes(): array
    {
        return [['5'], [null], [[]], [true], [5.0], [0], [21]];
    }
}
