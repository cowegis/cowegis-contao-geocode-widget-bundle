<?php

declare(strict_types=1);

namespace Cowegis\Bundle\ContaoGeocodeWidget\Tests\Coordinates;

use Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\CoordinateStorage;
use Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\InvalidCoordinates;
use Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\TextStorage;
use Cowegis\GeoJson\Position\Coordinates;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(TextStorage::class)]
final class TextStorageTest extends TestCase
{
    public function testIsCoordinateStorage(): void
    {
        self::assertInstanceOf(CoordinateStorage::class, new TextStorage());
    }

    public function testDecode(): void
    {
        $coordinates = (new TextStorage())->decode('52.520008,13.404954');

        self::assertInstanceOf(Coordinates::class, $coordinates);
        self::assertSame(52.520008, $coordinates->latitude());
        self::assertSame(13.404954, $coordinates->longitude());
    }

    public function testDecodeEmptyValue(): void
    {
        $storage = new TextStorage();

        self::assertNull($storage->decode(''));
        self::assertNull($storage->decode(null));
    }

    /** @return iterable<string, array{mixed}> */
    public static function invalidValues(): iterable
    {
        yield 'invalid text' => ['abc'];
        yield 'out of range' => ['10,181'];
        yield 'array' => [['52.5', '13.4']];
        yield 'number' => [52.5];
    }

    #[DataProvider('invalidValues')]
    public function testDecodeRejectsInvalidValues(mixed $value): void
    {
        $this->expectException(InvalidCoordinates::class);

        (new TextStorage())->decode($value);
    }

    public function testEncode(): void
    {
        $storage = new TextStorage();

        self::assertSame('52.520008,13.404954', $storage->encode(new Coordinates(13.404954, 52.520008)));
        self::assertSame('52.5,13.4,100', $storage->encode(new Coordinates(13.4, 52.5, 100.0)));
    }

    public function testEncodeEmptyValue(): void
    {
        self::assertSame('', (new TextStorage())->encode(null));
    }

    /** @return iterable<string, array{string}> */
    public static function roundTripValues(): iterable
    {
        yield 'latitude and longitude' => ['52.520008,13.404954'];
        yield 'with altitude' => ['-33.8688,151.2093,100'];
        yield 'small values' => ['0.00001,-0.0000001'];
    }

    #[DataProvider('roundTripValues')]
    public function testRoundTrip(string $value): void
    {
        $storage = new TextStorage();

        self::assertSame($value, $storage->encode($storage->decode($value)));
    }
}
