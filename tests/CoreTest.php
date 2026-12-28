<?php

declare(strict_types=1);

namespace Anuz\MiniApps\Tests;

use Anuz\MiniApps\Core\Base32;
use Anuz\MiniApps\Core\Dice;
use Anuz\MiniApps\Core\ErrorCorrection;
use Anuz\MiniApps\Core\Maze;
use Anuz\MiniApps\Core\QrCode;
use Anuz\MiniApps\Core\ReedSolomon;
use Anuz\MiniApps\Core\Totp;
use Anuz\MiniApps\Core\World;
use Anuz\MiniApps\InvalidInput;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CoreTest extends TestCase
{
    /** @return iterable<string, array{int, string}> From RFC 6238, appendix B. */
    public static function rfc6238(): iterable
    {
        yield '1970' => [59, '94287082'];
        yield '2005' => [1111111109, '07081804'];
        yield '2005, next step' => [1111111111, '14050471'];
        yield '2009' => [1234567890, '89005924'];
        yield '2033' => [2000000000, '69279037'];
        yield '2603' => [20000000000, '65353130'];
    }

    #[DataProvider('rfc6238')]
    public function testTotpMatchesTheStandard(int $time, string $code): void
    {
        self::assertSame($code, (new Totp('12345678901234567890', 8))->at($time));
    }

    public function testTotpAllowsOneStepOfClockDrift(): void
    {
        $totp = new Totp('12345678901234567890');
        $code = $totp->at(1_000_000);
        self::assertTrue($totp->verify($code, 1_000_030));
        self::assertTrue($totp->verify($code, 999_970));
        self::assertFalse($totp->verify($code, 1_000_090));
    }

    public function testBase32MatchesRfc4648(): void
    {
        foreach (['' => '', 'f' => 'MY', 'fo' => 'MZXQ', 'foo' => 'MZXW6', 'foob' => 'MZXW6YQ', 'fooba' => 'MZXW6YTB', 'foobar' => 'MZXW6YTBOI'] as $plain => $encoded) {
            self::assertSame($encoded, Base32::encode($plain));
            self::assertSame($plain, Base32::decode($encoded));
        }
        $this->expectException(InvalidInput::class);
        Base32::decode('MZXW1');
    }

    public function testReedSolomonMatchesAKnownSymbol(): void
    {
        // "HELLO WORLD" as version 1-M, the usual worked example.
        $data = [32, 91, 11, 120, 209, 114, 220, 77, 67, 64, 236, 17, 236, 17, 236, 17];
        self::assertSame([196, 35, 39, 119, 235, 215, 231, 226, 93, 23], ReedSolomon::checkBytes($data, 10));
    }

    public function testQrGrowsToFitAndRefusesTooMuch(): void
    {
        self::assertSame(1, QrCode::encode('hello')->version);
        self::assertSame(1, QrCode::encode(str_repeat('a', 14))->version);
        self::assertSame(2, QrCode::encode(str_repeat('a', 15))->version);
        self::assertSame(10, QrCode::encode(str_repeat('a', 271), ErrorCorrection::Low)->version);
        $this->expectException(InvalidInput::class);
        QrCode::encode(str_repeat('a', 272), ErrorCorrection::Low);
    }

    public function testGliderTravelsAcrossAWrappingWorld(): void
    {
        $rows = ['.#......', '..#.....', '###.....', '........', '........', '........', '........', '........'];
        $start = $world = World::fromRows($rows);
        for ($i = 0; $i < 32; $i++) {
            $world = $world->next();
            self::assertSame(5, $world->population());
        }
        self::assertEquals($this->draw($start), $this->draw($world)); // 8 cells diagonally is once around.
    }

    /** @return list<string> */
    private function draw(World $world): array
    {
        $rows = [];
        for ($y = 0; $y < $world->height; $y++) {
            $row = '';
            for ($x = 0; $x < $world->width; $x++) {
                $row .= $world->isAlive($x, $y) ? '#' : '.';
            }
            $rows[] = $row;
        }

        return $rows;
    }

    public function testMazeReachesEveryRoomByAWalkableRoute(): void
    {
        for ($seed = 1; $seed <= 25; $seed++) {
            $maze = Maze::carve(12, 9, new Dice($seed));
            ['distance' => $distance, 'route' => $route] = $maze->solve(0, 107);
            self::assertCount(108, $distance);
            self::assertSame([0, 107], [$route[0], $route[count($route) - 1]]);
            self::assertCount($distance[107] + 1, $route);
            for ($i = 1; $i < count($route); $i++) {
                self::assertTrue($maze->joined($route[$i - 1], $route[$i]));
            }
        }
    }
}
