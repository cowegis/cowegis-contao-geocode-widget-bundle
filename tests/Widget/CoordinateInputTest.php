<?php

declare(strict_types=1);

namespace Cowegis\Bundle\ContaoGeocodeWidget\Tests\Widget;

use Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\IncompleteCoordinates;
use Cowegis\Bundle\ContaoGeocodeWidget\Coordinates\InvalidCoordinates;
use Cowegis\Bundle\ContaoGeocodeWidget\Widget\CoordinateInput;
use Cowegis\GeoJson\Position\Coordinates;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(CoordinateInput::class)]
final class CoordinateInputTest extends TestCase
{
    public function testCombinedFields(): void
    {
        self::assertSame(
            [['key' => 'combined', 'name' => 'position', 'id' => 'position']],
            CoordinateInput::Combined->fields('position', 'position'),
        );
    }

    public function testSplitFields(): void
    {
        self::assertSame(
            [
                ['key' => 'latitude', 'name' => 'position[latitude]', 'id' => 'position'],
                ['key' => 'longitude', 'name' => 'position[longitude]', 'id' => 'position_longitude'],
            ],
            CoordinateInput::Split->fields('position', 'position'),
        );
    }

    public function testCombinedFormat(): void
    {
        self::assertSame(
            ['combined' => '52.5,13.4,100'],
            CoordinateInput::Combined->format(new Coordinates(13.4, 52.5, 100.0)),
        );
        self::assertSame(['combined' => ''], CoordinateInput::Combined->format(null));
    }

    public function testSplitFormat(): void
    {
        self::assertSame(
            ['latitude' => '52.5', 'longitude' => '13.4'],
            CoordinateInput::Split->format(new Coordinates(13.4, 52.5, 100.0)),
        );
        self::assertSame(['latitude' => '', 'longitude' => ''], CoordinateInput::Split->format(null));
    }

    /** @return iterable<string, array{CoordinateInput, mixed, array<string, string>}> */
    public static function submittedValues(): iterable
    {
        yield 'combined string' => [CoordinateInput::Combined, ' 52.5,13.4 ', ['combined' => '52.5,13.4']];
        yield 'combined number' => [CoordinateInput::Combined, 52.5, ['combined' => '52.5']];
        yield 'combined array' => [CoordinateInput::Combined, ['52.5', '13.4'], ['combined' => '']];
        yield 'combined null' => [CoordinateInput::Combined, null, ['combined' => '']];
        yield 'split array' => [
            CoordinateInput::Split,
            ['latitude' => ' 52.5', 'longitude' => '13.4 '],
            ['latitude' => '52.5', 'longitude' => '13.4'],
        ];
        yield 'split partial array' => [
            CoordinateInput::Split,
            ['latitude' => '52.5'],
            ['latitude' => '52.5', 'longitude' => ''],
        ];
        yield 'split nested array' => [
            CoordinateInput::Split,
            ['latitude' => ['52.5'], 'longitude' => '13.4'],
            ['latitude' => '', 'longitude' => '13.4'],
        ];
        yield 'split string' => [CoordinateInput::Split, '52.5,13.4', ['latitude' => '', 'longitude' => '']];
        yield 'split null' => [CoordinateInput::Split, null, ['latitude' => '', 'longitude' => '']];
    }

    /** @param array<string, string> $expected */
    #[DataProvider('submittedValues')]
    public function testNormalize(CoordinateInput $input, mixed $submitted, array $expected): void
    {
        self::assertSame($expected, $input->normalize($submitted));
    }

    public function testCombinedParse(): void
    {
        $coordinates = CoordinateInput::Combined->parse(['combined' => '52.5,13.4']);

        self::assertInstanceOf(Coordinates::class, $coordinates);
        self::assertSame(52.5, $coordinates->latitude());
        self::assertSame(13.4, $coordinates->longitude());
    }

    public function testCombinedParseEmptyValue(): void
    {
        self::assertNull(CoordinateInput::Combined->parse(['combined' => '']));
        self::assertNull(CoordinateInput::Combined->parse([]));
    }

    public function testCombinedParseRejectsInvalidValue(): void
    {
        $this->expectException(InvalidCoordinates::class);

        CoordinateInput::Combined->parse(['combined' => '91,13.4']);
    }

    public function testSplitParse(): void
    {
        $coordinates = CoordinateInput::Split->parse(['latitude' => '52.5', 'longitude' => '13.4']);

        self::assertInstanceOf(Coordinates::class, $coordinates);
        self::assertSame(52.5, $coordinates->latitude());
        self::assertSame(13.4, $coordinates->longitude());
        self::assertNull($coordinates->altitude());
    }

    public function testSplitParseEmptyValues(): void
    {
        self::assertNull(CoordinateInput::Split->parse(['latitude' => '', 'longitude' => '']));
        self::assertNull(CoordinateInput::Split->parse([]));
    }

    /** @return iterable<string, array{array<string, string>}> */
    public static function incompleteValues(): iterable
    {
        yield 'missing longitude' => [['latitude' => '52.5', 'longitude' => '']];
        yield 'missing latitude' => [['latitude' => '', 'longitude' => '13.4']];
        yield 'missing longitude key' => [['latitude' => '52.5']];
    }

    /** @param array<string, string> $values */
    #[DataProvider('incompleteValues')]
    public function testSplitParseRejectsIncompleteValues(array $values): void
    {
        $this->expectException(IncompleteCoordinates::class);

        CoordinateInput::Split->parse($values);
    }

    /** @return iterable<string, array{array<string, string>}> */
    public static function invalidSplitValues(): iterable
    {
        yield 'latitude out of range' => [['latitude' => '-91', 'longitude' => '13.4']];
        yield 'longitude out of range' => [['latitude' => '52.5', 'longitude' => '180.5']];
        yield 'not numeric' => [['latitude' => 'north', 'longitude' => '13.4']];
        yield 'combined notation in latitude' => [['latitude' => '52.5,13.4', 'longitude' => '13.4']];
    }

    /** @param array<string, string> $values */
    #[DataProvider('invalidSplitValues')]
    public function testSplitParseRejectsInvalidValues(array $values): void
    {
        $this->expectException(InvalidCoordinates::class);

        CoordinateInput::Split->parse($values);
    }

    public function testRoundTrip(): void
    {
        foreach (CoordinateInput::cases() as $input) {
            $coordinates = new Coordinates(-151.2093, -33.8688);
            $parsed      = $input->parse($input->normalize($this->submitted($input, $input->format($coordinates))));

            self::assertInstanceOf(Coordinates::class, $parsed);
            self::assertTrue($coordinates->equals($parsed), $input->value);
        }
    }

    /**
     * Convert the input values to the structure which is submitted by the form.
     *
     * @param array<string, string> $values
     */
    private function submitted(CoordinateInput $input, array $values): mixed
    {
        return $input === CoordinateInput::Combined ? $values['combined'] : $values;
    }
}
