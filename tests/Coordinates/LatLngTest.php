<?php

declare(strict_types=1);

namespace Cowegis\Bundle\ContaoGeocodeWidget\Tests\Coordinates;

use Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\InvalidCoordinates;
use Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\LatLng;
use Cowegis\GeoJson\Position\Coordinates;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(LatLng::class)]
final class LatLngTest extends TestCase
{
    public function testCreateFromNumericValues(): void
    {
        $coordinates = LatLng::create('52.520008', 13.404954, '34.5');

        self::assertSame(52.520008, $coordinates->latitude());
        self::assertSame(13.404954, $coordinates->longitude());
        self::assertSame(34.5, $coordinates->altitude());
    }

    public function testCreateWithoutAltitude(): void
    {
        self::assertNull(LatLng::create(1, 2)->altitude());
    }

    public function testCreateTrimsValues(): void
    {
        $coordinates = LatLng::create(' 52.5 ', ' 13.4');

        self::assertSame(52.5, $coordinates->latitude());
        self::assertSame(13.4, $coordinates->longitude());
    }

    /** @return iterable<string, array{mixed, mixed}> */
    public static function validRanges(): iterable
    {
        yield 'south west corner' => [-90, -180];
        yield 'north east corner' => [90, 180];
        yield 'origin' => [0, 0];
    }

    #[DataProvider('validRanges')]
    public function testCreateAcceptsRangeLimits(mixed $latitude, mixed $longitude): void
    {
        $coordinates = LatLng::create($latitude, $longitude);

        self::assertSame((float) $latitude, $coordinates->latitude());
        self::assertSame((float) $longitude, $coordinates->longitude());
    }

    /** @return iterable<string, array{mixed, mixed, mixed}> */
    public static function invalidValues(): iterable
    {
        yield 'latitude too small' => [-90.1, 0, null];
        yield 'latitude too large' => [90.1, 0, null];
        yield 'longitude too small' => [0, -180.1, null];
        yield 'longitude too large' => [0, 180.1, null];
        yield 'latitude not numeric' => ['abc', 0, null];
        yield 'longitude not numeric' => [0, 'abc', null];
        yield 'latitude empty' => ['', 0, null];
        yield 'latitude null' => [null, 0, null];
        yield 'latitude bool' => [true, 0, null];
        yield 'altitude not numeric' => [0, 0, 'abc'];
    }

    #[DataProvider('invalidValues')]
    public function testCreateRejectsInvalidValues(mixed $latitude, mixed $longitude, mixed $altitude): void
    {
        $this->expectException(InvalidCoordinates::class);

        LatLng::create($latitude, $longitude, $altitude);
    }

    /** @return iterable<string, array{string, float, float, float|null}> */
    public static function parsableValues(): iterable
    {
        yield 'latitude and longitude' => ['52.520008,13.404954', 52.520008, 13.404954, null];
        yield 'with altitude' => ['-33.8688,151.2093,100', -33.8688, 151.2093, 100.0];
        yield 'with whitespaces' => [' 52.5 , 13.4 ', 52.5, 13.4, null];
        yield 'with sign' => ['+52.5,-13.4', 52.5, -13.4, null];
    }

    #[DataProvider('parsableValues')]
    public function testParse(string $value, float $latitude, float $longitude, float|null $altitude): void
    {
        $coordinates = LatLng::parse($value);

        self::assertInstanceOf(Coordinates::class, $coordinates);
        self::assertSame($latitude, $coordinates->latitude());
        self::assertSame($longitude, $coordinates->longitude());
        self::assertSame($altitude, $coordinates->altitude());
    }

    public function testParseEmptyValue(): void
    {
        self::assertNull(LatLng::parse(''));
        self::assertNull(LatLng::parse('   '));
    }

    /** @return iterable<string, array{string}> */
    public static function unparsableValues(): iterable
    {
        yield 'single value' => ['52.5'];
        yield 'too many values' => ['1,2,3,4'];
        yield 'text' => ['abc'];
        yield 'semicolon separated' => ['52.5;13.4'];
        yield 'missing longitude' => ['52.5,'];
        yield 'out of range' => ['91,10'];
    }

    #[DataProvider('unparsableValues')]
    public function testParseRejectsInvalidValues(string $value): void
    {
        $this->expectException(InvalidCoordinates::class);

        LatLng::parse($value);
    }

    public function testToString(): void
    {
        self::assertSame('52.520008,13.404954', LatLng::toString(new Coordinates(13.404954, 52.520008)));
        self::assertSame('52.5,13.4,100', LatLng::toString(new Coordinates(13.4, 52.5, 100.0)));
    }

    /** @return iterable<string, array{float, string}> */
    public static function formattedNumbers(): iterable
    {
        yield 'decimal' => [52.520008, '52.520008'];
        yield 'integer value' => [52.0, '52'];
        yield 'negative' => [-13.4, '-13.4'];
        yield 'negative zero' => [-0.0, '0'];
        yield 'small value without exponent' => [0.00001, '0.00001'];
        yield 'tiny negative value without exponent' => [-0.0000001, '-0.0000001'];
        yield 'full precision' => [13.404954123456, '13.404954123456'];
    }

    #[DataProvider('formattedNumbers')]
    public function testFormat(float $value, string $expected): void
    {
        self::assertSame($expected, LatLng::format($value));
    }
}
