<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\CoordinateQuery;
use PHPUnit\Framework\TestCase;

final class CoordinateQueryTest extends TestCase
{
    public function testSystem(): void
    {
        $result = CoordinateQuery::parse('70:46');

        self::assertCount(1, $result);
        self::assertSame([null, 70, 46, null], [$result[0]->galaxy, $result[0]->x, $result[0]->y, $result[0]->position]);
    }

    public function testThreeNumbersArePlanetFirstThenGalaxySystem(): void
    {
        $result = CoordinateQuery::parse('70:46:3');

        self::assertCount(2, $result);
        self::assertSame([null, 70, 46, 3], [$result[0]->galaxy, $result[0]->x, $result[0]->y, $result[0]->position]);
        self::assertSame([70, 46, 3, null], [$result[1]->galaxy, $result[1]->x, $result[1]->y, $result[1]->position]);
    }

    public function testFullCoordinate(): void
    {
        $result = CoordinateQuery::parse('1:70:46:3');

        self::assertCount(1, $result);
        self::assertSame([1, 70, 46, 3], [$result[0]->galaxy, $result[0]->x, $result[0]->y, $result[0]->position]);
    }

    public function testAcceptsDotsSpacesAndParentheses(): void
    {
        self::assertCount(1, CoordinateQuery::parse('48.68'));
        self::assertCount(2, CoordinateQuery::parse('(70 : 46 : 3)'));
    }

    public function testNamesAreNotCoordinates(): void
    {
        self::assertSame([], CoordinateQuery::parse('Artos'));
        self::assertSame([], CoordinateQuery::parse('Ryu3'));
        self::assertSame([], CoordinateQuery::parse('70'));
        self::assertSame([], CoordinateQuery::parse('1:2:3:4:5'));
    }
}
