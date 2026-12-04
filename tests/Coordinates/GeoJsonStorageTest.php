<?php

declare(strict_types=1);

namespace Cowegis\Bundle\ContaoGeocodeWidget\Tests\Coordinates;

use Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\CoordinateStorage;
use Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\GeoJsonStorage;
use Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\InvalidCoordinates;
use Cowegis\GeoJson\Position\Coordinates;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(GeoJsonStorage::class)]
final class GeoJsonStorageTest extends TestCase
{
    public function testIsCoordinateStorage(): void
    {
        self::assertInstanceOf(CoordinateStorage::class, new GeoJsonStorage());
    }

    public function testDecodeJsonString(): void
    {
        $coordinates = (new GeoJsonStorage())->decode('{"type":"Point","coordinates":[13.404954,52.520008]}');

        self::assertInstanceOf(Coordinates::class, $coordinates);
        self::assertSame(52.520008, $coordinates->latitude());
        self::assertSame(13.404954, $coordinates->longitude());
        self::assertNull($coordinates->altitude());
    }

    public function testDecodeArray(): void
    {
        $coordinates = (new GeoJsonStorage())->decode(['type' => 'Point', 'coordinates' => [13.4, 52.5, 100]]);

        self::assertInstanceOf(Coordinates::class, $coordinates);
        self::assertSame(52.5, $coordinates->latitude());
        self::assertSame(13.4, $coordinates->longitude());
        self::assertSame(100.0, $coordinates->altitude());
    }

    public function testDecodeEmptyValue(): void
    {
        $storage = new GeoJsonStorage();

        self::assertNull($storage->decode(null));
        self::assertNull($storage->decode(''));
        self::assertNull($storage->decode('  '));
    }

    /** @return iterable<string, array{mixed}> */
    public static function invalidValues(): iterable
    {
        yield 'invalid json' => ['{bad'];
        yield 'json scalar' => ['"52.5,13.4"'];
        yield 'other geometry' => ['{"type":"LineString","coordinates":[[13.4,52.5],[13.5,52.6]]}'];
        yield 'missing type' => ['{"coordinates":[13.4,52.5]}'];
        yield 'missing coordinates' => ['{"type":"Point"}'];
        yield 'single coordinate' => ['{"type":"Point","coordinates":[13.4]}'];
        yield 'too many coordinates' => ['{"type":"Point","coordinates":[13.4,52.5,1,2]}'];
        yield 'object coordinates' => ['{"type":"Point","coordinates":{"lng":13.4,"lat":52.5}}'];
        yield 'non numeric coordinates' => ['{"type":"Point","coordinates":["a","b"]}'];
        yield 'latitude out of range' => ['{"type":"Point","coordinates":[13.4,95]}'];
        yield 'longitude out of range' => ['{"type":"Point","coordinates":[200,52.5]}'];
        yield 'text storage format' => ['52.5,13.4'];
        yield 'number' => [52.5];
    }

    #[DataProvider('invalidValues')]
    public function testDecodeRejectsInvalidValues(mixed $value): void
    {
        $this->expectException(InvalidCoordinates::class);

        (new GeoJsonStorage())->decode($value);
    }

    public function testEncode(): void
    {
        self::assertSame(
            '{"type":"Point","coordinates":[13.404954,52.520008]}',
            (new GeoJsonStorage())->encode(new Coordinates(13.404954, 52.520008)),
        );
    }

    public function testEncodeWithAltitude(): void
    {
        self::assertSame(
            '{"type":"Point","coordinates":[13.4,52.5,100.5]}',
            (new GeoJsonStorage())->encode(new Coordinates(13.4, 52.5, 100.5)),
        );
    }

    public function testEncodeEmptyValue(): void
    {
        self::assertNull((new GeoJsonStorage())->encode(null));
    }

    public function testRoundTrip(): void
    {
        $storage = new GeoJsonStorage();
        $value   = '{"type":"Point","coordinates":[-151.2093,-33.8688]}';

        self::assertSame($value, $storage->encode($storage->decode($value)));
    }
}
