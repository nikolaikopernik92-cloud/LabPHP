<?php
declare(strict_types=1);
namespace Tests\Unit;

use App\TeamSize;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TeamSizeTest extends TestCase
{
    public function testAcceptsMinimum(): void { self::assertSame(1, TeamSize::validate(1)); }
    public function testAcceptsMaximum(): void { self::assertSame(20, TeamSize::validate(20)); }
    public function testAcceptsTypical(): void { self::assertSame(5, TeamSize::validate(5)); }

    public function testRejectsBelowMinimum(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TeamSize::validate(0);
    }

    public function testRejectsAboveMaximum(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TeamSize::validate(21);
    }

    #[DataProvider('invalid')]
    public function testRejectsInvalid(int $v): void
    {
        $this->expectException(\InvalidArgumentException::class);
        TeamSize::validate($v);
    }

    public static function invalid(): array { return [[-1], [PHP_INT_MIN], [100]]; }
}
